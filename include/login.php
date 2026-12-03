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
$nextTheme = ($theme === 'dark') ? 'light' : 'dark';
$toggleUrl = (strpos($url, '?') !== false ? $url : './admin.php?id=login') . '&set-theme=' . $nextTheme;
?>

<div class="min-h-screen flex items-center justify-center px-4 py-12 relative overflow-hidden bg-slate-50 dark:bg-slate-950">
  <!-- Subtle background accent -->
  <div class="pointer-events-none absolute -top-32 left-1/2 -translate-x-1/2 w-[520px] h-[520px] rounded-full bg-indigo-500/10 dark:bg-indigo-500/15 blur-3xl"></div>

  <!-- Theme toggle top-right -->
  <a href="<?= $toggleUrl; ?>" class="fixed top-4 right-4 z-20 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-medium bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 shadow-soft backdrop-blur transition-colors" title="Switch Theme">
    <i class="fa <?= ($theme === 'dark') ? 'fa-sun-o text-amber-400' : 'fa-moon-o text-indigo-500'; ?>"></i>
    <span><?= ($theme === 'dark') ? 'Light Mode' : 'Dark Mode'; ?></span>
  </a>

  <div class="w-full max-w-sm relative z-10">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xl dark:shadow-black/40 overflow-hidden">
      <div class="px-6 pt-8 pb-6 text-center border-b border-slate-100 dark:border-slate-800/80">
        <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-100 dark:border-indigo-500/20 flex items-center justify-center shadow-sm">
          <img src="img/favicon.png" alt="MIKHMON Logo" class="w-9 h-9 object-contain">
        </div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">MIKHMON</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"><?= $_please_login ?> &middot; RouterOS v7</p>
      </div>

      <div class="p-6">
        <form autocomplete="off" action="" method="post" class="space-y-4">
          <div>
            <label for="_username" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Username</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                <i class="fa fa-user text-xs"></i>
              </span>
              <input class="w-full pl-9 pr-3 py-2.5 text-sm rounded-xl bg-slate-50 dark:bg-slate-800/90 text-slate-900 dark:text-white border border-slate-300 dark:border-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 transition" type="text" name="user" id="_username" placeholder="Username" required="1" autofocus>
            </div>
          </div>

          <div>
            <label for="_password" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Password</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                <i class="fa fa-lock text-xs"></i>
              </span>
              <input class="w-full pl-9 pr-10 py-2.5 text-sm rounded-xl bg-slate-50 dark:bg-slate-800/90 text-slate-900 dark:text-white border border-slate-300 dark:border-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 transition" type="password" name="pass" id="_password" placeholder="Password" required="1">
              <button type="button" id="togglePass" onclick="toggleLoginPass()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-indigo-500 dark:hover:text-indigo-400 cursor-pointer transition-colors" title="Show/Hide Password" aria-label="Show/Hide Password">
                <i id="togglePassIcon" class="fa fa-eye text-sm"></i>
              </button>
            </div>
          </div>

          <button class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-[0.99] text-white text-sm font-semibold shadow-md shadow-indigo-600/25 transition cursor-pointer flex items-center justify-center gap-2" type="submit" name="login">
            <i class="fa fa-sign-in"></i>
            <span>Login</span>
          </button>

          <?= $error; ?>
        </form>
      </div>
    </div>
    <p class="text-center text-[11px] text-slate-400 dark:text-slate-500 mt-5">
      MikroTik Hotspot Monitor &middot; Dark &amp; Light UI
    </p>
  </div>
</div>

<script>
  function toggleLoginPass() {
    var input = document.getElementById('_password');
    var icon = document.getElementById('togglePassIcon');
    if (input.type === 'password') {
      input.type = 'text';
      icon.classList.remove('fa-eye');
      icon.classList.add('fa-eye-slash');
    } else {
      input.type = 'password';
      icon.classList.remove('fa-eye-slash');
      icon.classList.add('fa-eye');
    }
  }
</script>

</div>
</body>
</html>
