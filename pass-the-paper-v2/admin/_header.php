<?php
function admin_header(string $title, string $active = ''): void {
    render_head($title, '../assets/app.css', 'admin');
    echo '<div class="wrap">' . brand_logo('../assets/', 'small') . '<h1>' . h($title) . '</h1><div class="admin-nav">';
    $links = [
        'dashboard' => ['index.php', 'Dashboard'],
        'participants' => ['participants.php', 'Participants'],
        'settings' => ['settings.php', 'Settings'],
        'results' => ['results.php', 'Results'],
        'reveal' => ['../reveal.php', 'Reveal'],
        'printable' => ['../printable.php', 'Printable'],
    ];
    foreach ($links as $key => [$href, $label]) {
        $cls = $key === $active ? ' class="current"' : '';
        echo '<a href="' . h($href) . '"' . $cls . '>' . h($label) . '</a>';
    }
    echo '<a href="logout.php">Logout</a>';
    echo '</div>';
}
function admin_footer(): void {
    echo '</div>';
    render_foot('../assets/app.js');
}
