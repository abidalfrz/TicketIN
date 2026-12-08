<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (ENVIRONMENT !== 'development' || ! env('ticketin.demoPayments', false)) {
            throw new RuntimeException('DemoSeeder memerlukan environment development dan pembayaran simulasi aktif.');
        }
        if ($this->db->table('users')->countAllResults() !== 0) {
            throw new RuntimeException('DemoSeeder ditujukan untuk database praktikum yang baru.');
        }

        $users = [];
        foreach (['admin' => 'Nadia Admin', 'organizer' => 'Aruna Organizer', 'officer' => 'Raka Petugas', 'customer' => 'Dina Pratama'] as $role => $name) {
            $this->db->table('users')->insert([
                'name' => $name,
                'email' => $role . '@ticketin.test',
                'role' => $role,
                'password_hash' => password_hash('TicketIN-Demo-14!', PASSWORD_DEFAULT),
            ]);
            $users[$role] = $this->db->insertID();
        }
        foreach (['Konser','Seminar','Workshop','Festival','Komunitas'] as $name) {
            $this->db->table('event_categories')->insert(['name' => $name]);
        }

        $events = [
            ['Svara Malam', 'svara-malam', 1, 'stage', 9, 'Surabaya Convention Hall', 'Konser lintas genre dari musisi independen Surabaya. Nikmati pertunjukan intim dan susunan lagu yang hanya dibawakan malam ini.', 85000],
            ['Design Forward', 'design-forward', 2, 'forum', 13, 'Gedung Riset ITS', 'Diskusi tentang desain digital, riset pengguna, dan membangun produk yang melayani kebutuhan sehari-hari.', 45000],
            ['Studio Kreatif', 'studio-kreatif', 3, 'studio', 17, 'Studio Kolaborasi Surabaya', 'Workshop praktik membuat identitas visual dalam tim kecil. Bawa laptop dan ide yang ingin dikembangkan.', 55000],
            ['Ruang Raya Festival', 'ruang-raya-festival', 4, 'festival', 22, 'Taman Budaya Jawa Timur', 'Pasar kreatif, pertunjukan musik, dan pameran karya dalam satu akhir pekan.', 35000],
        ];
        foreach ($events as [$name,$slug,$cat,$poster,$days,$venue,$description,$price]) {
            $this->db->table('events')->insert([
                'name' => $name, 'slug' => $slug, 'category_id' => $cat, 'poster' => "assets/events/{$poster}.jpg",
                'organizer_id' => $users['organizer'], 'venue' => $venue, 'address' => "$venue, Surabaya, Jawa Timur",
                'description' => $description, 'status' => 'published',
                'starts_at' => date('Y-m-d 17:00:00', strtotime("+$days days")),
                'ends_at' => date('Y-m-d 21:00:00', strtotime("+$days days")),
            ]);
            $event = $this->db->insertID();
            foreach ([['Regular', $price, 120], ['VIP', $price + 65000, 24]] as [$tier,$amount,$quota]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $event, 'name' => $tier, 'price' => $amount, 'quota' => $quota, 'max_per_order' => 5,
                    'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')),
                    'sale_end' => date('Y-m-d 12:00:00', strtotime("+$days days")),
                ]);
            }
            $this->db->table('event_officers')->insert(['event_id' => $event, 'officer_id' => $users['officer']]);
        }
    }
}
