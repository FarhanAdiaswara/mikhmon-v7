(function () {
  var sidenav = document.getElementById('sidenav');
  var main = document.getElementById('main');
  var openNav = document.getElementById('openNav');
  var closeNav = document.getElementById('closeNav');
  var backdrop = document.getElementById('sidenavBackdrop');
  var dropdowns = document.getElementsByClassName('dropdown-btn');

  function isMobile() {
    return window.innerWidth < 768;
  }

  function showSidebar() {
    if (!sidenav) return;
    sidenav.classList.remove('sidenav-collapsed');
    if (isMobile()) {
      if (backdrop) backdrop.classList.add('active');
    } else {
      if (main) main.classList.remove('main-expanded');
      if (backdrop) backdrop.classList.remove('active');
    }
    if (openNav) openNav.style.display = 'none';
    if (closeNav) closeNav.style.display = 'inline-flex';
  }

  function hideSidebar() {
    if (!sidenav) return;
    sidenav.classList.add('sidenav-collapsed');
    if (main) main.classList.add('main-expanded');
    if (backdrop) backdrop.classList.remove('active');
    if (openNav) openNav.style.display = 'inline-flex';
    if (closeNav) closeNav.style.display = 'none';
  }

  function syncLayout() {
    if (!sidenav) return;
    if (isMobile()) {
      hideSidebar();
    } else {
      showSidebar();
    }
  }

  if (openNav) openNav.addEventListener('click', showSidebar);
  if (closeNav) closeNav.addEventListener('click', hideSidebar);
  if (backdrop) backdrop.addEventListener('click', hideSidebar);

  window.addEventListener('resize', syncLayout);
  syncLayout();

  for (var i = 0; i < dropdowns.length; i++) {
    dropdowns[i].addEventListener('click', function () {
      this.classList.toggle('active');
      var container = this.nextElementSibling;
      if (!container) return;
      if (container.classList.contains('menu-open') || container.style.display === 'block') {
        container.classList.remove('menu-open');
        container.style.display = 'none';
      } else {
        container.classList.add('menu-open');
        container.style.display = 'block';
      }
    });
  }
})();
