<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="hero" style="padding:4rem 1.5rem; min-height:calc(100vh - 62px); display:flex; align-items:center;">
  <div class="container" style="max-width:440px; margin:0 auto; width:100%;">

    <div class="text-center mb-3">
      <div class="hero-subtitle">Welcome back</div>
      <h2>Log <span style="color:var(--neon)">In</span></h2>
      <p>Push your limits. Track your progress.</p>
    </div>

    <div class="card" style="margin-top:1.5rem;">
      <form action="<?= $siteUrl ?>/login.php" method="POST">
        <input type="hidden" name="action" value="login"/>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" required autofocus/>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="••••••••" required/>
        </div>

        <button type="submit" class="btn btn-neon btn-full" style="margin-top:.5rem;">
          Enter the Gym →
        </button>
      </form>

      <p class="text-center mt-2 text-muted">
        No account? <a href="<?= $siteUrl ?>/register.php">Register here</a>
      </p>
    </div>

    <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error mt-2">
      <?= $_GET['error'] === 'unauthorized' ? '⛔ Admin access required.' : htmlspecialchars($_GET['error']) ?>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
