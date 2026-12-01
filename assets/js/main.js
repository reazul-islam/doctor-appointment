// Small helpers used on every page

// 1) Mobile menu button on the public site
var menuButton = document.getElementById('menu-button');
var mobileMenu = document.getElementById('mobile-menu');
if (menuButton && mobileMenu) {
    menuButton.addEventListener('click', function () {
        mobileMenu.classList.toggle('hidden');
    });
}

// 2) Sidebar button in the user/admin panels (small screens)
var sidebarButton = document.getElementById('sidebar-button');
var sidebar = document.getElementById('sidebar');
if (sidebarButton && sidebar) {
    sidebarButton.addEventListener('click', function () {
        sidebar.classList.toggle('-translate-x-full');
    });
}

// 3) Print button (Reports page).  Usage:  <button type="button" data-print="1">Print</button>
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-print]');
    if (button) {
        window.print();
    }
});

// 4) Ask "Are you sure?" before a form is submitted.
//    Usage:  <form data-confirm="Delete this doctor?"> ... </form>
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message) {
        if (!confirm(message)) {
            event.preventDefault();
        }
    }
});
