<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketIn extends Migration
{
    public function up(): void
    {
        $schema = <<<'SQL'
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','organizer','officer','customer') NOT NULL DEFAULT 'customer',
    active TINYINT NOT NULL DEFAULT 1
);
CREATE TABLE event_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
);
CREATE TABLE events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(140) NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    poster VARCHAR(180),
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    venue VARCHAR(120) NOT NULL,
    address VARCHAR(220) NOT NULL,
    status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES event_categories(id),
    INDEX (status, starts_at)
);
CREATE TABLE event_officers (
    event_id INT UNSIGNED NOT NULL,
    officer_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (event_id, officer_id),
    FOREIGN KEY (event_id) REFERENCES events(id),
    FOREIGN KEY (officer_id) REFERENCES users(id)
);
CREATE TABLE ticket_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    name VARCHAR(70) NOT NULL,
    price INT UNSIGNED NOT NULL,
    quota INT UNSIGNED NOT NULL,
    reserved_qty INT UNSIGNED NOT NULL DEFAULT 0,
    sold_qty INT UNSIGNED NOT NULL DEFAULT 0,
    max_per_order SMALLINT UNSIGNED NOT NULL,
    sale_start DATETIME NOT NULL,
    sale_end DATETIME NOT NULL,
    active TINYINT NOT NULL DEFAULT 1,
    UNIQUE (event_id, name),
    FOREIGN KEY (event_id) REFERENCES events(id)
);
CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code CHAR(19) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NOT NULL,
    subtotal INT UNSIGNED NOT NULL,
    admin_fee INT UNSIGNED NOT NULL,
    total_amount INT UNSIGNED NOT NULL,
    status ENUM('pending','paid','expired','cancelled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    expired_at DATETIME NOT NULL,
    INDEX (status, expired_at),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (event_id) REFERENCES events(id)
);
CREATE TABLE booking_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL UNIQUE,
    ticket_category_id INT UNSIGNED NOT NULL,
    ticket_name VARCHAR(70) NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    unit_price INT UNSIGNED NOT NULL,
    attendees JSON NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (ticket_category_id) REFERENCES ticket_categories(id)
);
CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    reference CHAR(19) NOT NULL UNIQUE,
    amount INT UNSIGNED NOT NULL,
    status ENUM('pending','paid','failed','expired') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    paid_at DATETIME,
    INDEX (booking_id, status),
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
);
CREATE TABLE payment_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id VARCHAR(64) NOT NULL UNIQUE,
    payment_id INT UNSIGNED NOT NULL,
    result VARCHAR(30) NOT NULL,
    processed_at DATETIME NOT NULL,
    FOREIGN KEY (payment_id) REFERENCES payments(id)
);
CREATE TABLE e_tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_item_id INT UNSIGNED NOT NULL,
    code CHAR(19) NOT NULL UNIQUE,
    attendee_name VARCHAR(100) NOT NULL,
    qr_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    issued_at DATETIME NOT NULL,
    used_at DATETIME,
    FOREIGN KEY (booking_item_id) REFERENCES booking_items(id)
);
CREATE TABLE check_ins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT UNSIGNED NOT NULL UNIQUE,
    officer_id INT UNSIGNED NOT NULL,
    checked_at DATETIME NOT NULL,
    FOREIGN KEY (ticket_id) REFERENCES e_tickets(id),
    FOREIGN KEY (officer_id) REFERENCES users(id)
)
SQL;
        foreach (explode(";\n", trim($schema)) as $statement) {
            $this->db->query($statement . ' ENGINE=InnoDB');
        }
    }

    public function down(): void
    {
        foreach (['check_ins', 'e_tickets', 'payment_logs', 'payments', 'booking_items', 'bookings', 'ticket_categories', 'event_officers', 'events', 'event_categories', 'users'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
