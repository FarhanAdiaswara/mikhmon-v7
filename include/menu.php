<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
// hide all error
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {

  include('./include/version.php');

  if ($hotspot == "dashboard" || substr(end(explode("/", $url)), 0, 8) == "?session") {
    $shome = "active";
    $mpage = $_dashboard;
  } elseif ($hotspot == "quick-print" || $hotspot == "list-quick-print") {
    $squick = "active";
    $mpage = $_quick_print;
  } elseif ($hotspot == "users" || $userbyprofile != "" || $hotspot == "export-users" || $removehotspotuserbycomment != "" || $removehotspotuser != "" || $removehotspotusers != "" || $disablehotspotuser || $enablehotspotuser != "") {
    $susersl = "active";
    $susers = "active";
    $mpage = $_users;
    $umenu = "menu-open";
  } elseif ($hotspotuser == "add") {
    $sadduser = "active";
    $mpage = $_users;
    $susers = "active";
    $umenu = "menu-open";
  } elseif ($hotspotuser == "generate") {
    $sgenuser = "active";
    $mpage = $_users;
    $susers = "active";
    $umenu = "menu-open";
  } elseif ($userbyname != ""  || $resethotspotuser != "") {
    $susers = "active";
    $mpage = $_users;
    $umenu = "menu-open";
  } elseif ($hotspot == "user-profiles") {
    $suserprofiles = "active";
    $suserprof = "active";
    $mpage = $_user_profile;
    $upmenu = "menu-open";
  } elseif ($hotspot == "active" || $removeuseractive != "") {
    $sactive = "active";
    $mpage = $_hotspot_active;
    $hamenu = "menu-open";
  } elseif ($hotspot == "hosts" || $hotspot == "hostp" || $hotspot == "hosta" || $removehost != "") {
    $shosts = "active";
    $mpage = $_hosts;
    $hmenu = "menu-open";
  } elseif ($hotspot == "dhcp-leases") {
    $slease = "active";
    $mpage = $_dhcp_leases;
  } elseif ($minterface == "traffic-monitor") {
    $strafficmonitor = "active";
    $mpage = $_traffic_monitor;
  } elseif ($hotspot == "ipbinding" || $hotspot == "binding" || $removeipbinding != "" || $enableipbinding != "" || $disableipbinding != "") {
    $sipbind = "active";
    $mpage = $_ip_bindings;
    $ibmenu = "menu-open";
  } elseif ($hotspot == "template-editor") {
    $ssett = "active";
    $teditor = "active";
    $mpage = $_template_editor;
    $settmenu = "menu-open";
  } elseif ($hotspot == "uplogo") {
    $ssett = "active";
    $uplogo = "active";
    $mpage = $_upload_logo;
    $settmenu = "menu-open";
  } elseif ($hotspot == "cookies" || $removecookie != "") {
    $scookies = "active";
    $mpage = $_hotspot_cookies;
    $cmenu = "menu-open";
  } elseif ($hotspot == "log") {
    $log = "active";
    $slog = "active";
    $mpage = $_hotspot_log;
    $lmenu = "menu-open";
  } elseif ($report == "userlog") {
    $log = "active";
    $sulog = "active";
    $mpage = $_user_log;
    $lmenu = "menu-open";
  } elseif ($ppp == "secrets" || $ppp == "addsecret" || $enablesecr != "" || $disablesecr != "" || $removesecr != "" || $secretbyname != "") {
    $mppp = "active";
    $ssecrets = "active";
    $mpage = $_ppp_secrets;
    $pppmenu = "menu-open";
  } elseif ($ppp == "profiles" || $removepprofile != "" || $ppp == "add-profile" || $ppp == "edit-profile") {
    $mppp = "active";
    $spprofile = "active";
    $mpage = $_ppp_profiles;
    $pppmenu = "menu-open";
  } elseif ($ppp == "active" || $removepactive != "") {
    $mppp = "active";
    $spactive = "active";
    $mpage = $_ppp_active;
    $pppmenu = "menu-open";
  } elseif ($sys == "scheduler" || $enablesch != "" || $disablesch != "" || $removesch != "") {
    $sysmenu = "active";
    $ssch = "active";
    $mpage = $_system_scheduler;
    $schmenu = "menu-open";
  } elseif ($radius == "setup") {
    $sradius = "active";
    $sradsetup = "active";
    $radmenu = "menu-open";
    $mpage = ($langid == 'id') ? "Pengaturan RADIUS" : "RADIUS Setup";
  } elseif ($radius == "nas") {
    $sradius = "active";
    $sradnas = "active";
    $radmenu = "menu-open";
    $mpage = ($langid == 'id') ? "Klien NAS RADIUS" : "RADIUS NAS";
  } elseif ($radius == "profiles") {
    $sradius = "active";
    $sradprof = "active";
    $radmenu = "menu-open";
    $mpage = ($langid == 'id') ? "Profil RADIUS" : "RADIUS Profiles";
  } elseif ($radius == "users") {
    $sradius = "active";
    $sradusers = "active";
    $radmenu = "menu-open";
    $mpage = ($langid == 'id') ? "Pengguna RADIUS" : "RADIUS Users";
  } elseif ($radius == "accounting") {
    $sradius = "active";
    $sradacct = "active";
    $radmenu = "menu-open";
    $mpage = ($langid == 'id') ? "Aktif & Accounting RADIUS" : "RADIUS Accounting";
  } elseif ($userprofile == "add") {
    $suserprof = "active";
    $sadduserprof = "active";
    $mpage = $_user_profile;
    $upmenu = "menu-open";
  } elseif ($userprofilebyname != "") {
    $suserprof = "active";
    $mpage = $_user_profile;
    $upmenu = "menu-open";
  } elseif ($hotspot == "users-by-profile") {
    $susersbp = "active";
    $mpage = $_vouchers;
  } elseif ($userbyname != "") {
    $mpage = $_users;
    $susers = "active";
  } elseif ($hotspot == "about") {
    $mpage = $_about;
    $sabout = "active";
  } elseif ($id == "sessions" || $id == "remove" || $router == "new") {
    $ssesslist = "active";
    $mpage = $_admin_settings;
  } elseif ($id == "settings" && $session == "new") {
    $snsettings = "active";
    $mpage = $_add_router;
  } elseif ($id == "settings" || $id == "connect") {
    $ssettings = "active";
    $mpage = $_session_settings;
  } elseif ($id == "about") {
    $sabout = "active";
    $mpage = $_about;
  } elseif ($id == "uplogo") {
    $suplogo = "active";
    $mpage = $_upload_logo;
  } elseif ($id == "editor") {
    $seditor = "active";
    $mpage = $_template_editor;
  }
}

if ($idleto != "disable") {
  $didleto = 'display:inline-flex;';
} else {
  $didleto = 'display:none;';
}

$nextTheme = ($theme === 'dark') ? 'light' : 'dark';
$cleanUrl = explode("&set-theme", $url)[0];
$themeToggleUrl = $cleanUrl . (strpos($cleanUrl, '?') !== false ? '&' : '?') . 'set-theme=' . $nextTheme;
?>
<span style="display:none;" id="idto"><?= $idleto; ?></span>
<div id="sidenavBackdrop" class="sidenav-backdrop"></div>

<?php if ($id != "") { ?>

  <header id="navbar" class="navbar">
    <div class="navbar-left">
      <a id="openNav" class="navbar-hover" href="javascript:void(0)" title="Open Menu"><i class="fa fa-bars"></i></a>
      <a id="closeNav" class="navbar-hover" href="javascript:void(0)" title="Close Menu"><i class="fa fa-bars"></i></a>
      <a id="brand" href="javascript:void(0)">MIKHMON</a>
      <span id="cpage"><?= $mpage; ?></span>
    </div>
    <div class="navbar-right">
      <a title="Idle Timeout" class="nav-pill" style="<?= $didleto; ?>"><i class="fa fa-clock-o text-indigo-500"></i><span id="timer" class="font-mono"></span></a>
      <select class="slang ses hidden sm:inline-block" title="Language">
        <option><?= $language ?></option>
        <?php
        $fileList = glob('lang/*');
        foreach ($fileList as $filename) {
          if (is_file($filename)) {
            $filename = substr(explode("/", $filename)[1], 0, -4);
            if ($filename != "isocodelang") {
              echo '<option value="' . $url . '&setlang=' . $filename . '">' . $isocodelang[$filename] . '</option>';
            }
          }
        }
        ?>
      </select>
      <button type="button" id="btnWebUpdate" onclick="triggerWebUpdate()" class="hidden items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm transition-colors cursor-pointer" title="<?= ($langid == 'id') ? 'Pembaruan tersedia' : 'Update available'; ?>">
        <i class="fa fa-cloud-download"></i>
        <span>Update</span>
      </button>
      <a href="javascript:void(0)" onclick="notify('<?= $_loading_theme ?>'); stheme('<?= $themeToggleUrl; ?>')" class="nav-pill" title="Switch to <?= ucfirst($nextTheme); ?> theme">
        <i class="fa <?= ($theme === 'dark') ? 'fa-sun-o text-amber-400' : 'fa-moon-o text-indigo-500'; ?>"></i>
        <span class="hidden md:inline"><?= ($theme === 'dark') ? 'Light' : 'Dark'; ?></span>
      </a>
      <a id="logout" href="./admin.php?id=logout" class="nav-logout" title="<?= $_logout ?>">
        <i class="fa fa-sign-out"></i>
        <span class="hidden sm:inline"><?= $_logout ?></span>
      </a>
    </div>
  </header>

  <aside id="sidenav" class="sidenav">
    <?php if (($id == "settings" && $session == "new") || $id == "settings" && $router == "new") {
    } else if ($id == "settings" || $id == "editor" || $id == "uplogo" || $id == "connect") {
    ?>
      <div class="sidenav-header">
        <div class="text-[10px] uppercase tracking-widest text-indigo-500 dark:text-indigo-400 font-semibold mb-0.5">Session</div>
        <h3 id="MikhmonSession"><?= $session; ?></h3>
      </div>
      <a class="connect menu <?= $shome; ?>" id="<?= $session; ?>&c=settings"><i class='fa fa-tachometer'></i><span><?= $_dashboard ?></span></a>
      <a href="./admin.php?id=settings&session=<?= $session; ?>" class="menu <?= $ssettings; ?>" title="Mikhmon Settings"><i class='fa fa-gear'></i><span><?= $_session_settings ?></span></a>
      <a href="./admin.php?id=uplogo&session=<?= $session; ?>" class="menu <?= $suplogo; ?>"><i class="fa fa-upload"></i><span><?= $_upload_logo ?></span></a>
      <a href="./admin.php?id=editor&template=default&session=<?= $session; ?>" class="menu <?= $seditor; ?>"><i class="fa fa-edit"></i><span><?= $_template_editor ?></span></a>
      <div class="spa"></div>
    <?php
    } ?>
    <div class="px-3 pt-1 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Admin</div>
    <a href="./admin.php?id=sessions" class="menu <?= $ssesslist; ?>"><i class="fa fa-server"></i><span><?= $_admin_settings ?></span></a>
    <a href="./admin.php?id=settings&router=new-<?= rand(1111, 9999) ?>" class="menu <?= $snsettings ?>"><i class="fa fa-plus-circle"></i><span><?= $_add_router ?></span></a>
    <a href="./admin.php?id=about" class="menu <?= $sabout; ?>"><i class="fa fa-info-circle"></i><span><?= $_about ?></span></a>
  </aside>

  <script>
    $(document).ready(function() {
      $(".connect").click(function() {
        notify("<?= $_connecting ?>");
        connect(this.id)
      });
      $(".stheme").change(function() {
        notify("<?= $_loading_theme ?>");
        stheme(this.value)
      });
      $(".slang").change(function() {
        notify("<?= $_loading ?>");
        stheme(this.value)
      });
    });
  </script>
  <div id="notify">
    <div class="message"></div>
  </div>
  <div id="temp"></div>
<?php
  include('./info.php');
} else { ?>

  <header id="navbar" class="navbar">
    <div class="navbar-left">
      <a id="openNav" class="navbar-hover" href="javascript:void(0)" title="Open Menu"><i class="fa fa-bars"></i></a>
      <a id="closeNav" class="navbar-hover" href="javascript:void(0)" title="Close Menu"><i class="fa fa-bars"></i></a>
      <a id="brand" href="./?session=<?= $session; ?>">MIKHMON</a>
      <span id="cpage"><?= $mpage; ?></span>
    </div>
    <div class="navbar-right">
      <a title="Idle Timeout" class="nav-pill hidden sm:inline-flex" style="<?= $didleto; ?>"><i class="fa fa-clock-o text-indigo-500"></i><span id="timer" class="font-mono"></span></a>
      <select class="connect optfa ses max-w-[130px] sm:max-w-[180px]" title="Switch Router Session">
        <option id="MikhmonSession" value="<?= $session; ?>"><?= $hotspotname; ?></option>
        <?php
        foreach (file('./include/config.php') as $line) {
          $sesname = explode("'", $line)[1];
          if ($sesname != "" && $sesname != "mikhmon") {
            if ($sesname == $session) {
              echo '<option value="' . $sesname . '">' . $sesname . ' &#x2666;</option>';
            } else {
              echo '<option value="' . $sesname . '">' . $sesname . '</option>';
            }
          }
        }
        ?>
      </select>
      <button type="button" id="btnWebUpdate" onclick="triggerWebUpdate()" class="hidden items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm transition-colors cursor-pointer" title="<?= ($langid == 'id') ? 'Pembaruan tersedia' : 'Update available'; ?>">
        <i class="fa fa-cloud-download"></i>
        <span>Update</span>
      </button>
      <a href="javascript:void(0)" onclick="notify('<?= $_loading_theme ?>'); stheme('<?= $themeToggleUrl; ?>')" class="nav-pill" title="Switch to <?= ucfirst($nextTheme); ?> theme">
        <i class="fa <?= ($theme === 'dark') ? 'fa-sun-o text-amber-400' : 'fa-moon-o text-indigo-500'; ?>"></i>
        <span class="hidden md:inline"><?= ($theme === 'dark') ? 'Light' : 'Dark'; ?></span>
      </a>
      <a id="logout" href="./?hotspot=logout&session=<?= $session; ?>" class="nav-logout" title="<?= $_logout ?>">
        <i class="fa fa-sign-out"></i>
        <span class="hidden sm:inline"><?= $_logout ?></span>
      </a>
    </div>
  </header>

  <aside id="sidenav" class="sidenav">
    <div class="sidenav-header">
      <div class="text-[10px] uppercase tracking-widest text-indigo-500 dark:text-indigo-400 font-semibold mb-0.5 flex items-center justify-center gap-1.5">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span> Router
      </div>
      <h3><?= $identity; ?></h3>
    </div>

    <a href="./?session=<?= $session; ?>" class="menu <?= $shome; ?>"><i class="fa fa-dashboard"></i><span><?= $_dashboard ?></span></a>

    <!--hotspot-->
    <div class="dropdown-btn <?= $susers . $suserprof . $sactive . $shosts . $sipbind . $scookies; ?>">
      <i class="fa fa-wifi"></i><span>Hotspot</span><i class="fa fa-caret-down"></i>
    </div>
    <div class="dropdown-container <?= $umenu . $upmenu . $hamenu . $hmenu . $ibmenu . $cmenu; ?>">
      <!--users-->
      <div class="dropdown-btn <?= $susers; ?>">
        <i class="fa fa-users"></i><span><?= $_users ?></span><i class="fa fa-caret-down"></i>
      </div>
      <div class="dropdown-container <?= $umenu; ?>">
        <a href="./?hotspot=users&profile=all&session=<?= $session; ?>" class="<?= $susersl; ?>"><i class="fa fa-list"></i><span><?= $_user_list ?></span></a>
        <a href="./?hotspot-user=add&session=<?= $session; ?>" class="<?= $sadduser; ?>"><i class="fa fa-user-plus"></i><span><?= $_add_user ?></span></a>
        <a href="./?hotspot-user=generate&session=<?= $session; ?>" class="<?= $sgenuser; ?>"><i class="fa fa-magic"></i><span><?= $_generate ?></span></a>
      </div>
      <!--profile-->
      <div class="dropdown-btn <?= $suserprof; ?>">
        <i class="fa fa-pie-chart"></i><span><?= $_user_profile ?></span><i class="fa fa-caret-down"></i>
      </div>
      <div class="dropdown-container <?= $upmenu; ?>">
        <a href="./?hotspot=user-profiles&session=<?= $session; ?>" class="<?= $suserprofiles; ?>"><i class="fa fa-list"></i><span><?= $_user_profile_list ?></span></a>
        <a href="./?user-profile=add&session=<?= $session; ?>" class="<?= $sadduserprof; ?>"><i class="fa fa-plus-square"></i><span><?= $_add_user_profile ?></span></a>
      </div>
      <a href="./?hotspot=active&session=<?= $session; ?>" class="menu <?= $sactive; ?>"><i class="fa fa-wifi"></i><span><?= $_hotspot_active ?></span></a>
      <a href="./?hotspot=hosts&session=<?= $session; ?>" class="menu <?= $shosts; ?>"><i class="fa fa-laptop"></i><span><?= $_hosts ?></span></a>
      <a href="./?hotspot=ipbinding&session=<?= $session; ?>" class="menu <?= $sipbind; ?>"><i class="fa fa-address-book"></i><span><?= $_ip_bindings ?></span></a>
      <a href="./?hotspot=cookies&session=<?= $session; ?>" class="menu <?= $scookies; ?>"><i class="fa fa-hourglass"></i><span><?= $_hotspot_cookies ?></span></a>
    </div>

    <!--radius-->
    <div class="dropdown-btn <?= $sradius; ?>">
      <i class="fa fa-shield"></i><span>RADIUS</span><i class="fa fa-caret-down"></i>
    </div>
    <div class="dropdown-container <?= $radmenu; ?>">
      <a href="./?radius=setup&session=<?= $session; ?>" class="<?= $sradsetup; ?>"><i class="fa fa-download"></i><span><?= ($langid == 'id') ? 'Pengaturan &amp; Installer' : 'Setup &amp; Installer'; ?></span></a>
      <a href="./?radius=nas&session=<?= $session; ?>" class="<?= $sradnas; ?>"><i class="fa fa-server"></i><span><?= ($langid == 'id') ? 'Klien NAS' : 'NAS Clients'; ?></span></a>
      <a href="./?radius=profiles&session=<?= $session; ?>" class="<?= $sradprof; ?>"><i class="fa fa-pie-chart"></i><span><?= ($langid == 'id') ? 'Profil' : 'Profiles'; ?></span></a>
      <a href="./?radius=users&session=<?= $session; ?>" class="<?= $sradusers; ?>"><i class="fa fa-users"></i><span><?= ($langid == 'id') ? 'Pengguna &amp; Generate' : 'Users &amp; Generate'; ?></span></a>
      <a href="./?radius=accounting&session=<?= $session; ?>" class="<?= $sradacct; ?>"><i class="fa fa-list-alt"></i><span><?= ($langid == 'id') ? 'Aktif &amp; Accounting' : 'Active &amp; Accounting'; ?></span></a>
    </div>

    <a href="./?hotspot=quick-print&session=<?= $session; ?>" class="menu <?= $squick; ?>"><i class="fa fa-print"></i><span><?= $_quick_print ?></span></a>
    <a href="./?hotspot=users-by-profile&session=<?= $session; ?>" class="menu <?= $susersbp; ?>"><i class="fa fa-ticket"></i><span><?= $_vouchers ?></span></a>

    <!--log-->
    <div class="dropdown-btn <?= $log; ?>">
      <i class="fa fa-align-justify"></i><span><?= $_log ?></span><i class="fa fa-caret-down"></i>
    </div>
    <div class="dropdown-container <?= $lmenu; ?>">
      <a href="./?hotspot=log&session=<?= $session; ?>" class="<?= $slog; ?>"><i class="fa fa-wifi"></i><span><?= $_hotspot_log ?></span></a>
      <a href="./?report=userlog&idbl=<?= date("m") . date("Y"); ?>&session=<?= $session; ?>" class="<?= $sulog; ?>"><i class="fa fa-users"></i><span><?= $_user_log ?></span></a>
    </div>

    <!--system-->
    <div class="dropdown-btn <?= $sysmenu; ?>">
      <i class="fa fa-cogs"></i><span><?= $_system ?></span><i class="fa fa-caret-down"></i>
    </div>
    <div class="dropdown-container <?= $schmenu; ?>">
      <a href="./?system=scheduler&session=<?= $session; ?>" class="<?= $ssch; ?>"><i class="fa fa-clock-o"></i><span><?= $_system_scheduler ?></span></a>
      <a href="./admin.php?id=reboot&session=<?= $session; ?>"><i class="fa fa-refresh"></i><span><?= $_system_reboot ?></span></a>
      <a href="./admin.php?id=shutdown&session=<?= $session; ?>"><i class="fa fa-power-off"></i><span><?= $_system_off ?></span></a>
    </div>

    <a href="./?hotspot=dhcp-leases&session=<?= $session; ?>" class="menu <?= $slease; ?>"><i class="fa fa-sitemap"></i><span><?= $_dhcp_leases ?></span></a>
    <a href="./?interface=traffic-monitor&session=<?= $session; ?>" class="menu <?= $strafficmonitor; ?>"><i class="fa fa-area-chart"></i><span><?= $_traffic_monitor ?></span></a>

    <div class="spa"></div>

    <!--settings-->
    <div class="dropdown-btn <?= $ssett; ?>">
      <i class="fa fa-gear"></i><span><?= $_settings ?></span><i class="fa fa-caret-down"></i>
    </div>
    <div class="dropdown-container <?= $settmenu; ?>">
      <a href="./admin.php?id=settings&session=<?= $session; ?>" class="menu"><i class="fa fa-sliders"></i><span><?= $_session_settings ?></span></a>
      <a href="./admin.php?id=sessions" class="menu"><i class="fa fa-server"></i><span><?= $_admin_settings ?></span></a>
      <a href="./?hotspot=uplogo&session=<?= $session; ?>" class="menu <?= $uplogo; ?>"><i class="fa fa-upload"></i><span><?= $_upload_logo ?></span></a>
      <a href="./?hotspot=template-editor&template=default&session=<?= $session; ?>" class="menu <?= $teditor; ?>"><i class="fa fa-edit"></i><span><?= $_template_editor ?></span></a>
    </div>

    <a href="./?hotspot=about&session=<?= $session; ?>" class="menu <?= $sabout; ?>"><i class="fa fa-info-circle"></i><span><?= $_about ?></span></a>
  </aside>

  <script>
    $(document).ready(function() {
      $(".connect").change(function() {
        notify("<?= $_connecting ?>");
        connect(this.value)
      });
      $(".stheme").change(function() {
        notify("<?= $_loading_theme ?>");
        stheme(this.value)
      });
    });
  </script>
  <div id="notify">
    <div class="message"></div>
  </div>
  <div id="temp"></div>
<?php
  include('./include/info.php');
} ?>

<script>
  var mikhmonUpdateInfo = null;
  var mikhmonUpdating = false;

  $(document).ready(function() {
    $.getJSON('./settings/update_action.php?action=check', function(res) {
      if (res && res.ok && res.has_update) {
        mikhmonUpdateInfo = res;
        var btn = document.getElementById('btnWebUpdate');
        if (btn) {
          btn.classList.remove('hidden');
          btn.classList.add('inline-flex');
        }
      }
    });
  });

  function triggerWebUpdate() {
    if (mikhmonUpdating || !mikhmonUpdateInfo) return;
    var isId = (window.MIKHMON_LANG === 'id');
    var info = mikhmonUpdateInfo;
    var verHtml = '<div class="mt-2 px-3 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-mono">'
      + (info.local_short || '-') + ' &rarr; <b class="text-emerald-500">' + (info.remote_short || 'latest') + '</b>'
      + (info.remote_msg ? '<div class="mt-1 font-sans text-slate-600 dark:text-slate-300">' + $('<div>').text(info.remote_msg).html() + '</div>' : '')
      + '</div>';

    if (!info.is_linux) {
      mikhmonAlert(
        'info',
        isId ? 'Pembaruan Tersedia' : 'Update Available',
        (isId ? 'Versi baru tersedia di GitHub. Jalankan <code>git pull</code> di terminal untuk memperbarui.' : 'A new version is available on GitHub. Run <code>git pull</code> in your terminal to update.') + verHtml
      );
      return;
    }

    if (!info.can_web_update) {
      mikhmonAlert(
        'info',
        isId ? 'Aktifkan Update 1-Klik' : 'Enable 1-Click Update',
        (isId ? 'Jalankan perintah ini sekali di SSH Ubuntu agar tombol Update bisa langsung berjalan dari web:' : 'Run this command once in Ubuntu SSH to enable 1-click Web Update:')
        + '<div class="mt-2 p-2 rounded-lg bg-slate-950 text-sky-400 font-mono text-[11px] break-all">' + $('<div>').text(info.setup_cmd).html() + '</div>'
        + verHtml
      );
      return;
    }

    mikhmonAlert(
      'confirm',
      isId ? 'Update MIKHMON' : 'Update MIKHMON',
      (isId ? 'Pembaruan baru tersedia di GitHub. Update MIKHMON sekarang? (Konfigurasi Anda tetap aman.)' : 'A new update is available on GitHub. Update MIKHMON now? (Your config remains safe.)') + verHtml,
      function(ok) {
        if (!ok) return;
        mikhmonUpdating = true;
        var btn = document.getElementById('btnWebUpdate');
        if (btn) {
          btn.disabled = true;
          btn.innerHTML = '<i class="fa fa-circle-o-notch fa-spin"></i> <span>' + (isId ? 'Memperbarui...' : 'Updating...') + '</span>';
        }
        $.ajax({
          url: './settings/update_action.php',
          type: 'POST',
          data: { action: 'run_update' },
          dataType: 'json',
          success: function(res) {
            mikhmonUpdating = false;
            if (res && res.ok) {
              mikhmonAlert('success', isId ? 'Update Berhasil' : 'Update Succeeded', res.message, function() {
                location.reload();
              });
            } else {
              if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-cloud-download"></i> <span>Update</span>';
              }
              mikhmonAlert('error', isId ? 'Update Gagal' : 'Update Failed', (res && res.message) ? res.message : 'Unknown error');
            }
          },
          error: function(xhr) {
            mikhmonUpdating = false;
            if (btn) {
              btn.disabled = false;
              btn.innerHTML = '<i class="fa fa-cloud-download"></i> <span>Update</span>';
            }
            mikhmonAlert('error', 'Error', (isId ? 'Request update gagal' : 'Update request failed') + ' (' + xhr.status + ').');
          }
        });
      },
      '<i class="fa fa-cloud-download"></i> Update'
    );
  }
</script>

<div id="main">
  <div id="loading" class="lds-dual-ring"></div>
  <?php if ($hotspot == 'template-editor' || $id == 'editor') {
    echo '<div class="main-container">';
  } else {
    echo '<div class="main-container" style="display:none">';
  }
  ?>
