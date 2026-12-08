<?php

namespace Tests;

use App\Database\Migrations\CreateTicketIn;
use App\Services\BookingService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use DomainException;

final class BookingFlowTest extends CIUnitTestCase
{
    private const SECRET = 'ticketin-phpunit-fixture-secret-123456789';

    private ?BaseConnection $connection = null;
    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('TICKETIN_MYSQL_TEST') !== '1') {
            self::markTestSkipped('Set TICKETIN_MYSQL_TEST=1 dan siapkan database ticketin_test.');
        }

        $config = config('Database')->default;
        $config['database'] = 'ticketin_test';
        $this->connection = Database::connect($config, false);
        $this->connection->initialize();
        require_once APPPATH . 'Database/Migrations/2026-12-02-000001_CreateTicketIn.php';
        $schema = new CreateTicketIn(Database::forge($this->connection));
        $schema->down();
        $schema->up();
        $this->service = new BookingService($this->connection);
        $_ENV['ticketin.paymentSecret'] = self::SECRET;

        $this->connection->table('users')->insertBatch([
            ['id'=>1,'role'=>'customer','name'=>'Peserta','email'=>'customer@test.invalid','password_hash'=>'fixture'],
            ['id'=>2,'role'=>'organizer','name'=>'Organizer','email'=>'org@test.invalid','password_hash'=>'fixture'],
            ['id'=>3,'role'=>'officer','name'=>'Petugas','email'=>'officer@test.invalid','password_hash'=>'fixture'],
            ['id'=>4,'role'=>'officer','name'=>'Petugas lain','email'=>'other@test.invalid','password_hash'=>'fixture'],
        ]);
        $this->connection->table('event_categories')->insert(['id'=>1,'name'=>'Seminar']);
        $this->connection->table('events')->insert([
            'id'=>1,'organizer_id'=>2,'category_id'=>1,'name'=>'Seminar Uji','slug'=>'seminar-uji','description'=>'Acara uji.',
            'starts_at'=>date('Y-m-d H:i:s', time()+7200),'ends_at'=>date('Y-m-d H:i:s', time()+9900),
            'venue'=>'Ruang Uji','address'=>'Surabaya','status'=>'published',
        ]);
        $this->connection->table('event_officers')->insert(['event_id'=>1,'officer_id'=>3]);
        $this->connection->table('ticket_categories')->insert([
            'id'=>1,'event_id'=>1,'name'=>'Regular','price'=>20000,'quota'=>2,'max_per_order'=>2,
            'sale_start'=>date('Y-m-d H:i:s', time()-3600),'sale_end'=>date('Y-m-d H:i:s', time()+3600),
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->connection !== null) {
            (new CreateTicketIn(Database::forge($this->connection)))->down();
            $this->connection->close();
            unset($_ENV['ticketin.paymentSecret']);
        }
        parent::tearDown();
    }

    public function testExpiredBookingReleasesQuotaAndRejectsOverselling(): void
    {
        $booking = $this->service->reserve(1,1,1,['Peserta A','Peserta B']);
        $this->assertQuota(2, 0);
        $this->reject(fn () => $this->service->reserve(1,1,1,['Peserta C']), 'Sisa tiket tidak mencukupi');
        $this->connection->table('bookings')->where('code',$booking)->update(['expired_at'=>'2000-01-01 00:00:00']);

        $this->assertSame(1, $this->service->expire());
        $this->assertSame('expired', $this->connection->table('bookings')->where('code',$booking)->get()->getRowArray()['status']);
        $this->assertQuota(0, 0);
        $new = $this->service->reserve(1,1,1,['Peserta C']);
        $id = $this->connection->table('bookings')->where('code',$new)->get()->getRowArray()['id'];
        $this->service->cancel((int) $id, 1);
        $this->assertQuota(0, 0);
    }

    public function testSignedPaymentIssuesOneTicketPerPersonAndCheckInCannotRepeat(): void
    {
        $this->service->reserve(1,1,1,['Peserta A','Peserta B']);
        $payment = $this->service->startPayment(1,1);
        $this->assertSame($payment, $this->service->startPayment(1,1));
        $wrong = $this->paymentBody($payment, 45001, 'evt-wrong-amount');
        $this->reject(fn () => $this->apply($wrong), 'nominal pembayaran berbeda', 422);
        $body = $this->paymentBody($payment, 45000, 'evt-payment-paid');
        $this->reject(fn () => $this->service->applyCallback($body,'invalid'), 'Tanda tangan', 401);
        $this->assertSame('paid', $this->apply($body));
        $this->assertSame('paid', $this->apply($body));
        $this->assertQuota(0, 2);
        $this->assertSame(1, $this->connection->table('payment_logs')->countAllResults());
        $tickets = $this->connection->table('e_tickets')->orderBy('id')->get()->getResultArray();
        $this->assertCount(2,$tickets);
        $this->assertNotSame($tickets[0]['qr_token'], $tickets[1]['qr_token']);
        $this->reject(fn () => $this->service->checkIn(1,$tickets[0]['qr_token'],4,'officer'), 'tidak berlaku');
        $this->assertSame('Peserta A', $this->service->checkIn(1,$tickets[0]['qr_token'],3,'officer')['attendee_name']);
        $this->reject(fn () => $this->service->checkIn(1,$tickets[0]['qr_token'],3,'officer'), 'sudah digunakan');
        $this->assertSame(1, $this->connection->table('check_ins')->countAllResults());
    }

    private function paymentBody(string $reference, int $amount, string $event): string
    {
        return json_encode(['event_id'=>$event,'reference'=>$reference,'amount'=>$amount,'status'=>'paid'], JSON_THROW_ON_ERROR);
    }

    private function apply(string $body): string
    {
        return $this->service->applyCallback($body, hash_hmac('sha256', $body, self::SECRET));
    }

    private function assertQuota(int $reserved, int $sold): void
    {
        $row = $this->connection->table('ticket_categories')->where('id',1)->get()->getRowArray();
        $this->assertSame([$reserved,$sold], [(int)$row['reserved_qty'],(int)$row['sold_qty']]);
    }

    private function reject(callable $operation, string $message, int $status = 0): void
    {
        try {
            $operation();
            self::fail('Operasi seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString($message,$e->getMessage());
            $this->assertSame($status,$e->getCode());
        }
    }
}
