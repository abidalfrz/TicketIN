<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\BookingService;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Throwable;

class Management extends BaseController
{
    public function dashboard(): string
    {
        (new BookingService(db_connect()))->expire();
        $rows = $this->reportRows('', '');
        $recent = $this->scoped(db_connect()->table('bookings b')->select('b.code, b.status, b.total_amount, e.name AS event_name')
            ->join('events e', 'e.id = b.event_id'))->orderBy('b.id', 'DESC')->get(6)->getResultArray();

        return view('dashboard', ['title' => 'Dashboard pengelola', 'rows' => $rows, 'recent' => $recent]);
    }

    public function events(): string
    {
        $events = $this->scoped(db_connect()->table('events e')->select('e.*, c.name AS category, u.name AS organizer')
            ->join('event_categories c','c.id = e.category_id')->join('users u','u.id = e.organizer_id'))
            ->orderBy('e.starts_at')->get()->getResultArray();

        return view('manage_events', ['title' => 'Kelola acara', 'events' => $events]);
    }

    public function eventForm(int $id = 0): string
    {
        $db = db_connect();

        return view('event_form', [
            'title' => $id ? 'Edit acara' : 'Tambah acara',
            'event' => $id ? $this->event($id) : null,
            'categories' => $db->table('event_categories')->orderBy('name')->get()->getResultArray(),
            'organizers' => $db->table('users')->select('id, name')->where(['role'=>'organizer','active'=>1])->orderBy('name')->get()->getResultArray(),
        ]);
    }

    public function saveEvent(int $id = 0): RedirectResponse
    {
        $existing = $id ? $this->event($id) : null;
        $db = db_connect();
        $data = [];
        foreach (['name', 'category_id', 'venue', 'address', 'description', 'status', 'starts_at', 'ends_at'] as $field) {
            $data[$field] = $this->text($field);
        }
        $user = session('user');
        $data['organizer_id'] = $user['role'] === 'admin' ? $this->text('organizer_id') : (string) $user['id'];
        $rules = [
            'name' => 'required|min_length[3]|max_length[140]',
            'category_id' => 'required|is_natural_no_zero|is_not_unique[event_categories.id]',
            'organizer_id' => 'required|is_natural_no_zero',
            'venue' => 'required|max_length[120]', 'address' => 'required|max_length[220]',
            'description' => 'required|min_length[10]|max_length[4000]',
            'status' => 'required|in_list[draft,published,archived]',
            'starts_at' => 'required|valid_date[Y-m-d\TH:i]', 'ends_at' => 'required|valid_date[Y-m-d\TH:i]',
        ];
        $target = $id ? "admin/events/{$id}/edit" : 'admin/events/new';
        $back = redirect()->to($target);
        if (! $this->validateData($data, $rules)) {
            return $back->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($data['ends_at'] <= $data['starts_at'] || ! $db->table('users')
            ->where(['id'=>$data['organizer_id'],'role'=>'organizer','active'=>1])->countAllResults()
        ) {
            return $back->withInput()->with('error', 'Pastikan jadwal berurutan dan organizer masih aktif.');
        }

        $data['starts_at'] = str_replace('T', ' ', $data['starts_at']) . ':00';
        $data['ends_at'] = str_replace('T', ' ', $data['ends_at']) . ':00';
        $newFile = null;
        $upload = $this->request->getFile('poster');
        if ($upload && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $this->validate(['poster' => 'uploaded[poster]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]|max_size[poster,2048]'])) {
                return $back->withInput()->with('errors', $this->validator->getErrors());
            }
            $newFile = $upload->getRandomName();
            $upload->move(FCPATH . 'uploads/events', $newFile);
            $data['poster'] = 'uploads/events/' . $newFile;
        }
        $table = $db->table('events');
        try {
            if ($id) {
                $table->where('id', $id)->update($data);
            } else {
                $base = mb_substr(url_title(convert_accented_characters($data['name']), '-', true), 0, 145);
                $table->insert($data + ['slug' => ($base ?: 'acara') . '-' . bin2hex(random_bytes(4))]);
            }
        } catch (Throwable $e) {
            if ($newFile !== null) {
                unlink(FCPATH . 'uploads/events/' . $newFile);
            }

            throw $e;
        }
        if ($newFile !== null && str_starts_with($existing['poster'] ?? '', 'uploads/events/') && is_file(FCPATH . $existing['poster'])) {
            unlink(FCPATH . $existing['poster']);
        }

        return redirect()->to('admin/events')->with('success', 'Acara tersimpan.');
    }

    public function archive(int $id): RedirectResponse
    {
        $this->event($id);
        db_connect()->table('events')->where('id', $id)->update(['status' => 'archived']);

        return redirect()->to('admin/events')->with('success', 'Acara diarsipkan.');
    }

    public function tiers(int $id): string
    {
        $event = $this->event($id);
        $db = db_connect();
        $tiers = $db->table('ticket_categories')->where('event_id', $id)->orderBy('id')->get()->getResultArray();
        $officers = $db->table('users')->select('id, name')->where(['active'=>1,'role'=>'officer'])->orderBy('name')->get()->getResultArray();
        $assigned = $db->table('event_officers a')->select('u.id, u.name')->join('users u','u.id = a.officer_id')
            ->where('a.event_id', $id)->get()->getResultArray();

        return view('manage_tiers', ['title' => 'Kategori tiket', 'event' => $event, 'tiers' => $tiers, 'officers' => $officers, 'assigned' => $assigned]);
    }

    public function saveTier(int $id, int $tier = 0): RedirectResponse
    {
        $event = $this->event($id);
        $db = db_connect();
        $table = $db->table('ticket_categories');
        if ($tier && ! $table->where(['id' => $tier, 'event_id' => $id])->countAllResults()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $data = [];
        foreach (['name','price','quota','max_per_order','sale_start','sale_end','active'] as $field) {
            $data[$field] = $this->text($field);
        }
        $back = redirect()->to("admin/events/{$id}/tickets");
        if (! $this->validateData($data, [
            'name' => 'required|max_length[70]', 'price' => 'required|is_natural|less_than_equal_to[100000000]',
            'quota' => 'required|is_natural_no_zero|less_than_equal_to[1000000]',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[10]',
            'sale_start' => 'required|valid_date[Y-m-d\TH:i]', 'sale_end' => 'required|valid_date[Y-m-d\TH:i]',
            'active' => 'required|in_list[0,1]',
        ])) {
            return $back->with('errors', $this->validator->getErrors());
        }
        $data['sale_start'] = str_replace('T', ' ', $data['sale_start']) . ':00';
        $data['sale_end'] = str_replace('T', ' ', $data['sale_end']) . ':00';
        if ($data['sale_start'] >= $data['sale_end'] || $data['sale_end'] > $event['starts_at']) {
            return $back->with('error', 'Periode penjualan harus berurutan dan berakhir sebelum acara dimulai.');
        }
        try {
            if ($tier) {
                $db->table('ticket_categories')->where(['id' => $tier, 'event_id' => $id])
                    ->where('reserved_qty + sold_qty <= ' . (int) $data['quota'], null, false)->update($data);
                if ($db->affectedRows() === 0 && ! $db->table('ticket_categories')->where(['id' => $tier,'event_id' => $id])
                    ->where('reserved_qty + sold_qty <= ' . (int) $data['quota'], null, false)->countAllResults()
                ) {
                    return $back->with('error', 'Kuota baru di bawah jumlah tiket terjual dan direservasi.');
                }
            } else {
                $db->table('ticket_categories')->insert($data + ['event_id' => $id]);
            }
        } catch (DatabaseException $e) {
            if ((int) $e->getCode() !== 1062) {
                throw $e;
            }

            return $back->with('error', 'Nama kategori tiket sudah dipakai pada acara ini.');
        }

        return $back->with('success', 'Kategori tiket tersimpan.');
    }

    public function assign(int $id): RedirectResponse
    {
        $this->event($id);
        $officer = (int) $this->text('officer_id');
        $db = db_connect();
        $back = redirect()->to("admin/events/{$id}/tickets");
        if (! $db->table('users')->where(['id'=>$officer,'role'=>'officer','active'=>1])->countAllResults()) {
            return $back->with('error', 'Pilih petugas yang aktif.');
        }
        $assignment = ['event_id'=>$id, 'officer_id'=>$officer];
        if ($this->text('action') === 'remove') {
            $db->table('event_officers')->where($assignment)->delete();
        } else {
            $db->table('event_officers')->ignore(true)->insert($assignment);
        }

        return $back->with('success', 'Penugasan petugas diperbarui.');
    }

    public function transactions(string $type): string
    {
        $db = db_connect();
        (new BookingService($db))->expire();
        $query = $this->scoped($db->table('bookings b')->select('b.code, b.total_amount, b.status, b.created_at, e.name AS event_name, u.name AS customer')
            ->join('events e','e.id = b.event_id')->join('users u','u.id = b.user_id'));
        if ($type === 'payments') {
            $query->select('p.reference, p.status AS payment_status, p.amount')->join('payments p','p.booking_id = b.id')->orderBy('p.id','DESC');
        } else {
            $query->orderBy('b.id','DESC');
        }
        $page = max(1, min(100000, (int) $this->request->getGet('page')));
        $total = $query->countAllResults(false);

        return view('transactions', [
            'title' => $type === 'payments' ? 'Pembayaran' : 'Daftar booking', 'type' => $type,
            'rows' => $query->get(20, ($page - 1)*20)->getResultArray(),
            'pager' => service('pager')->makeLinks($page, 20, $total),
        ]);
    }

    public function users(): string
    {
        $q = $this->request->getGet('q');
        $q = is_string($q) ? trim($q) : '';
        $model = (new UserModel())->select('id,name,email,role,active');
        if ($q !== '') {
            $model->groupStart()->like('name',$q)->orLike('email',$q)->groupEnd();
        }
        $rows = $model->orderBy('id')->paginate(15);

        return view('users', ['title'=>'Pengguna', 'rows'=>$rows,'q'=>$q,'pager'=>$model->pager]);
    }

    public function saveUser(int $id = 0): RedirectResponse
    {
        $model = new UserModel();
        $existing = $id ? $model->find($id) : null;
        if ($id && ! $existing) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = redirect()->to('admin/users');
        $data = ['name' => $this->text('name'), 'email' => strtolower($this->text('email')), 'role' => $this->text('role'), 'active' => $this->text('active')];
        if (! $this->validateData($data, [
            'name'=>'required|min_length[3]|max_length[100]', 'email'=>'required|valid_email|max_length[160]',
            'role'=>'required|in_list[admin,organizer,officer,customer]', 'active'=>'required|in_list[0,1]',
        ])) {
            return $back->with('errors', $this->validator->getErrors());
        }
        if ($id === (int) session('user')['id'] && ($data['role'] !== 'admin' || $data['active'] !== '1')) {
            return $back->with('error', 'Admin tidak dapat menonaktifkan atau menurunkan perannya sendiri.');
        }
        $db = db_connect();
        if ($existing && $existing['role'] !== $data['role'] && (
            $db->table('events')->where('organizer_id', $id)->countAllResults()
            || $db->table('event_officers')->where('officer_id', $id)->countAllResults()
        )) {
            return $back->with('error', 'Lepas penugasan acara sebelum mengubah peran.');
        }
        $password = $this->text('password', trim: false);
        if ($password !== '' || ! $id) {
            if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                return $back->with('error', 'Kata sandi harus 8–72 byte.');
            }
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        try {
            if ($id) {
                $model->update($id, $data);
            } else {
                $model->insert($data);
            }
        } catch (DatabaseException $e) {
            if ((int) $e->getCode() !== 1062) {
                throw $e;
            }

            return $back->with('error', 'Email sudah terdaftar.');
        }

        return $back->with('success', 'Akun pengguna tersimpan.');
    }

    public function categories(): string
    {
        return view('categories', ['title'=>'Kategori acara', 'rows'=>db_connect()->table('event_categories')->orderBy('name')->get()->getResultArray()]);
    }

    public function saveCategory(int $id = 0): RedirectResponse
    {
        $name = $this->text('name');
        $back = redirect()->to('admin/categories');
        if ($name === '' || mb_strlen($name) > 60) {
            return $back->with('error', 'Nama kategori wajib diisi, maksimal 60 karakter.');
        }
        $table = db_connect()->table('event_categories');
        try {
            if ($id) {
                $table->where('id', $id)->update(['name'=>$name]);
            } else {
                $table->insert(['name'=>$name]);
            }
        } catch (DatabaseException $e) {
            if ((int) $e->getCode() !== 1062) {
                throw $e;
            }

            return $back->with('error', 'Kategori sudah ada.');
        }

        return $back->with('success', 'Kategori acara tersimpan.');
    }

    public function deleteCategory(int $id): RedirectResponse
    {
        $back = redirect()->to('admin/categories');
        try {
            db_connect()->table('event_categories')->where('id', $id)->delete();
        } catch (DatabaseException $e) {
            if ((int) $e->getCode() !== 1451) {
                throw $e;
            }

            return $back->with('error', 'Kategori masih dipakai oleh acara.');
        }

        return $back->with('success', 'Kategori dihapus.');
    }

    public function report(string $format = ''): string|ResponseInterface
    {
        $dates = [];
        foreach (['from','to'] as $field) {
            $value = $this->request->getGet($field);
            $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
            $dates[$field] = $date && $date->format('Y-m-d') === $value ? $value : '';
        }
        $rows = $this->reportRows($dates['from'], $dates['to']);
        $data = $dates + ['title'=>'Laporan acara','rows'=>$rows,'print'=>$format === 'pdf'];
        if ($format === 'pdf') {
            $pdf = new Dompdf();
            $pdf->loadHtml(view('report', $data));
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();

            return $this->response->setContentType('application/pdf')->setHeader('Content-Disposition','attachment; filename="laporan-ticketin.pdf"')->setBody($pdf->output());
        }
        if ($format === 'csv') {
            $stream = fopen('php://temp', 'w+');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Acara','Mulai','Tiket terjual','Pendapatan (Rp)','Check-in'], ',', '"', '');
            foreach ($rows as $r) {
                $name = preg_match('/^\s*[=+@-]/', $r['name']) ? "'" . $r['name'] : $r['name'];
                fputcsv($stream, [$name,$r['starts_at'],$r['sold'],$r['revenue'],$r['checked']], ',', '"', '');
            }
            rewind($stream);
            $csv = stream_get_contents($stream);
            fclose($stream);

            return $this->response->setContentType('text/csv')->setHeader('Content-Disposition','attachment; filename="laporan-ticketin.csv"')->setBody($csv);
        }

        return view('report', $data);
    }

    private function reportRows(string $from, string $to): array
    {
        $query = $this->scoped(db_connect()->table('events e')->select('e.name,e.starts_at')
            ->select('(SELECT COALESCE(SUM(t.sold_qty),0) FROM ticket_categories t WHERE t.event_id=e.id) AS sold', false)
            ->select("(SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b WHERE b.event_id=e.id AND b.status='paid') AS revenue", false)
            ->select('(SELECT COUNT(*) FROM check_ins c JOIN e_tickets t ON t.id=c.ticket_id JOIN booking_items i ON i.id=t.booking_item_id JOIN bookings b ON b.id=i.booking_id WHERE b.event_id=e.id) AS checked', false));
        if ($from !== '') {
            $query->where('e.starts_at >=', $from . ' 00:00:00');
        }
        if ($to !== '') {
            $query->where('e.starts_at <=', $to . ' 23:59:59');
        }

        return $query->orderBy('e.starts_at')->get()->getResultArray();
    }

    private function event(int $id): array
    {
        return $this->scoped(db_connect()->table('events e'))->where('e.id',$id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    private function scoped(BaseBuilder $query): BaseBuilder
    {
        $user = session('user');
        if ($user['role'] === 'organizer') {
            $query->where('e.organizer_id',$user['id']);
        }

        return $query;
    }
}
