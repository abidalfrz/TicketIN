<?php

namespace App\Controllers;

use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;

class Events extends BaseController
{
    public function home(): string
    {
        return $this->catalog(true);
    }

    public function index(): string
    {
        return $this->catalog(false);
    }

    private function catalog(bool $home): string
    {
        $db = db_connect();
        (new BookingService($db))->expire();
        $q = $this->request->getGet('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $category = (int) $this->request->getGet('category');
        $now = date('Y-m-d H:i:s');
        $price = $db->table('ticket_categories t')->selectMin('t.price')->where('t.event_id = e.id', null, false)
            ->where(['t.active' => 1, 't.sale_start <=' => $now, 't.sale_end >' => $now])
            ->where('t.quota > t.reserved_qty + t.sold_qty', null, false);
        $query = $db->table('events e')->select('e.*, c.name AS category')->selectSubquery($price, 'price')
            ->join('event_categories c', 'c.id = e.category_id')->where('e.status', 'published')
            ->where('e.starts_at >', $now);
        if ($q !== '') {
            $query->groupStart()->like('e.name', $q)->orLike('e.venue', $q)->groupEnd();
        }
        if ($category > 0) {
            $query->where('e.category_id', $category);
        }
        $page = max(1, min(100000, (int) $this->request->getGet('page')));
        $count = $query->countAllResults(false);

        return view('catalog', [
            'title' => $home ? 'Temukan acara berikutnya' : 'Jelajahi acara', 'home' => $home, 'q' => $q, 'category' => $category,
            'categories' => $db->table('event_categories')->orderBy('id')->get()->getResultArray(),
            'events' => $query->orderBy('e.starts_at')->get($home ? 4 : 12, $home ? 0 : ($page - 1) * 12)->getResultArray(),
            'pager' => $home ? '' : service('pager')->makeLinks($page, 12, $count, 'default_full'),
        ]);
    }

    public function show(string $slug): string
    {
        $db = db_connect();
        $event = $db->table('events e')->select('e.*, c.name AS category, u.name AS organizer')
            ->join('event_categories c', 'c.id = e.category_id')->join('users u','u.id = e.organizer_id')
            ->where(['e.slug' => $slug, 'e.status' => 'published'])->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
        (new BookingService($db))->expire((int) $event['id']);
        $tiers = $db->table('ticket_categories')->where(['event_id' => $event['id'], 'active' => 1])->orderBy('price')->get()->getResultArray();

        return view('event', ['title' => $event['name'], 'event' => $event, 'tiers' => $tiers]);
    }
}
