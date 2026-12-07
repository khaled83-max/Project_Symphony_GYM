<?php require __DIR__ . '/../layouts/header.php'; ?>

<section class="hero" style="padding:4rem 1.5rem; min-height:calc(100vh - 62px); display:flex; align-items:center;">
  <div class="container" style="max-width:480px; margin:0 auto; width:100%;">

    <div class="text-center mb-3">
      <div class="hero-subtitle">Join the community</div>
      <h2>Create <span style="color:var(--neon)">Account</span></h2>
      <p>Free to join. Start training today.</p>
    </div>

    <div class="card" style="margin-top:1.5rem;">
      <form action="<?= $siteUrl ?>/register.php" method="POST">
        <input type="hidden" name="action" value="register"/>

        <div class="form-group">
          <label for="name">Full Name</label>
          <input type="text" id="name" name="name" placeholder="Jane Doe" required minlength="2"/>
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" required/>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Min. 6 characters" required minlength="6"/>
        </div>

        <div class="form-group">
          <label for="confirm">Confirm Password</label>
          <input type="password" id="confirm" name="confirm" placeholder="Repeat password" required/>
        </div>

        <!-- Strength bar -->
        <div id="strength-bar" style="height:4px; border-radius:99px; background:var(--border); margin-bottom:1rem; overflow:hidden;">
          <div id="strength-fill" style="height:100%; width:0; border-radius:99px; transition:width .3s, background .3s;"></div>
        </div>
        <p id="strength-label" class="text-muted" style="font-size:.75rem; margin-bottom:.75rem;"></p>

        <button type="submit" class="btn btn-neon btn-full">Create Account →</button>
      </form>

      <p class="text-center mt-2 text-muted">
        Already a member? <a href="<?= $siteUrl ?>/login.php">Log in</a>
      </p>
    </div>

  </div>
</section>

<script>
const pwInput = document.getElementById('password');
const fill    = document.getElementById('strength-fill');
const label   = document.getElementById('strength-label');

pwInput.addEventListener('input', () => {
  const v = pwInput.value;
  let score = 0;
  if (v.length >= 6)              score++;
  if (v.length >= 10)             score++;
  if (/[A-Z]/.test(v))            score++;
  if (/[0-9]/.test(v))            score++;
  if (/[^A-Za-z0-9]/.test(v))    score++;

  const levels = [
    { w:'0%',   bg:'transparent', txt:'' },
    { w:'25%',  bg:'#EF4444',     txt:'Weak' },
    { w:'50%',  bg:'#F59E0B',     txt:'Fair' },
    { w:'75%',  bg:'#E8FF00',     txt:'Good' },
    { w:'100%', bg:'#22C55E',     txt:'Strong' },
  ];
  const lv = levels[Math.min(score, 4)];
  fill.style.width      = lv.w;
  fill.style.background = lv.bg;
  label.textContent     = lv.txt;
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
