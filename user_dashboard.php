<?php
session_start();
require_once 'db.php';

// Redirect to login if not signed in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username'] ?? 'Guest');
$userId   = (int) $_SESSION['user_id'];

// Fetch events from MySQL (with fallback sample data if table is empty while testing)
try {
    $stmt = $pdo->query("SELECT id, title, event_date, location, price, available_slots, category FROM events ORDER BY event_date ASC");
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    $events = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | Event Booking</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

    <!-- Top Navigation -->
    <header class="topbar">
        <div class="brand">
            <span class="brand-dot"></span>
            <h2>EventHub</h2>
        </div>
        <div class="user-actions">
            <button id="themeToggle" class="btn-outline" title="Switch Theme">Dark Mode</button>
            <span class="welcome-text">Hi, <strong><?= $username ?></strong></span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main class="container">
        <!-- Summary Cards -->
        <section class="stats-grid">
            <div class="stat-card">
                <p class="stat-label">Available Events</p>
                <h3 id="statEvents"><?= count($events) ?></h3>
            </div>
            <div class="stat-card">
                <p class="stat-label">My Bookings</p>
                <h3 id="statBookings">0</h3>
            </div>
            <div class="stat-card">
                <p class="stat-label">Total Spent</p>
                <h3 id="statSpent">KES 0</h3>
            </div>
        </section>

        <!-- Interactive Filter & Tabs Bar -->
        <section class="controls-bar">
            <div class="tabs">
                <button class="tab-btn active" data-tab="explore">Explore Events</button>
                <button class="tab-btn" data-tab="my-bookings">My Tickets (<span id="ticketBadge">0</span>)</button>
            </div>

            <div class="filters">
                <input type="text" id="searchInput" placeholder="Search event or venue...">
                <select id="categoryFilter">
                    <option value="all">All Categories</option>
                    <option value="Tech">Tech</option>
                    <option value="Music">Music</option>
                    <option value="Workshop">Workshop</option>
                </select>
            </div>
        </section>

        <!-- Tab 1: Explore Events Grid -->
        <section id="explore" class="tab-content active">
            <div class="events-grid" id="eventsGrid">
                <?php if (!empty($events)): ?>
                    <?php foreach ($events as $event): ?>
                        <article class="event-card"
                                 data-id="<?= $event['id'] ?>"
                                 data-title="<?= htmlspecialchars($event['title']) ?>"
                                 data-category="<?= htmlspecialchars($event['category'] ?? 'General') ?>"
                                 data-price="<?= (float) $event['price'] ?>"
                                 data-slots="<?= (int) $event['available_slots'] ?>">
                            <div class="card-top">
                                <span class="badge"><?= htmlspecialchars($event['category'] ?? 'Event') ?></span>
                                <span class="slots-left"><?= (int) $event['available_slots'] ?> slots left</span>
                            </div>
                            <h4><?= htmlspecialchars($event['title']) ?></h4>
                            <p class="meta">Date: <?= htmlspecialchars($event['event_date']) ?></p>
                            <p class="meta">Venue: <?= htmlspecialchars($event['location']) ?></p>
                            <div class="card-footer">
                                <span class="price">KES <?= number_format((float) $event['price']) ?></span>
                                <button class="btn-primary book-btn">Book Seat</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Fallback sample cards so you can test the UI immediately -->
                    <article class="event-card" data-id="101" data-title="Nairobi Tech Meetup" data-category="Tech" data-price="500" data-slots="25">
                        <div class="card-top">
                            <span class="badge">Tech</span>
                            <span class="slots-left">25 slots left</span>
                        </div>
                        <h4>Nairobi Tech Meetup</h4>
                        <p class="meta">Date: 2026-12-20</p>
                        <p class="meta">Venue: iHub, Kilimani</p>
                        <div class="card-footer">
                            <span class="price">KES 500</span>
                            <button class="btn-primary book-btn">Book Seat</button>
                        </div>
                    </article>

                    <article class="event-card" data-id="102" data-title="Acoustic Night Live" data-category="Music" data-price="1200" data-slots="14">
                        <div class="card-top">
                            <span class="badge">Music</span>
                            <span class="slots-left">14 slots left</span>
                        </div>
                        <h4>Acoustic Night Live</h4>
                        <p class="meta">Date: 2026-12-24</p>
                        <p class="meta">Venue: Alchemist, Westlands</p>
                        <div class="card-footer">
                            <span class="price">KES 1,200</span>
                            <button class="btn-primary book-btn">Book Seat</button>
                        </div>
                    </article>

                    <article class="event-card" data-id="103" data-title="Full-Stack PHP Bootcamp" data-category="Workshop" data-price="800" data-slots="10">
                        <div class="card-top">
                            <span class="badge">Workshop</span>
                            <span class="slots-left">10 slots left</span>
                        </div>
                        <h4>Full-Stack PHP Bootcamp</h4>
                        <p class="meta">Date: 2026-12-28</p>
                        <p class="meta">Venue: Nyeri Innovation Hub</p>
                        <div class="card-footer">
                            <span class="price">KES 800</span>
                            <button class="btn-primary book-btn">Book Seat</button>
                        </div>
                    </article>
                <?php endif; ?>
            </div>
            <p id="emptyMessage" class="empty-state hidden">No events match your search.</p>
        </section>

        <!-- Tab 2: My Booked Tickets -->
        <section id="my-bookings" class="tab-content">
            <div id="bookingsList" class="bookings-list">
                <p class="empty-state">You haven't booked any tickets yet. Click "Book Seat" on an event!</p>
            </div>
        </section>
    </main>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal hidden">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalEventTitle">Book Ticket</h3>
                <button id="closeModal" class="close-btn">&times;</button>
            </div>
            <form id="bookingForm">
                <input type="hidden" id="modalEventId">
                <p class="modal-info">Price per ticket: <strong id="modalUnitPrice">KES 0</strong></p>

                <label for="ticketQty">Number of Tickets:</label>
                <input type="number" id="ticketQty" min="1" max="10" value="1" required>

                <div class="total-box">
                    <span>Total Amount:</span>
                    <strong id="modalTotal">KES 0</strong>
                </div>

                <button type="submit" class="btn-primary full-width">Confirm Booking</button>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="toast hidden"></div>

    <script src="dashboard.js"></script>
</body>
</html>