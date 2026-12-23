<?php
require 'config.php';

$title = 'Home';
require 'header.php';
?>
<section class="hero">
  <div class="wrap">
    <div>
      <span class="pill"><i></i> Quick and secure sign up</span>
      <h1>Find your next <span>car</span> with confidence</h1>
      <p>Create your account, stay in touch with us and get answers to your questions, all in one place.</p>
      <div class="btns">
        <?php if (empty($_SESSION['user_id'])): ?>
          <a class="btn btn-primary" href="register.php">Create account</a>
          <a class="btn btn-ghost" href="register.php?login=1">Login</a>
        <?php else: ?>
          <a class="btn btn-primary" href="register.php?login=1">My account</a>
          <a class="btn btn-ghost" href="contact.php">Contact us</a>
        <?php endif; ?>
      </div>
      <div class="trust">
        <span>Secure accounts</span>
        <span>Fast registration</span>
        <span>Friendly support</span>
      </div>
    </div>
    <div class="car-stage">
      <div class="chip c1">Welcome<small>Join in a minute</small></div>
      <svg class="car-svg" viewBox="0 0 520 240" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Car illustration">
        <defs>
          <linearGradient id="cb" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffa24d"/><stop offset="1" stop-color="#ff6a00"/></linearGradient>
          <linearGradient id="gl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d6e9ff"/><stop offset="1" stop-color="#7fa8d8"/></linearGradient>
        </defs>
        <ellipse cx="260" cy="214" rx="215" ry="14" fill="rgba(0,0,0,.35)"/>
        <path d="M40 172 C40 152 55 142 80 138 L130 130 C160 94 200 80 260 80 C330 80 372 102 396 130 L440 136 C470 140 484 152 484 174 L484 188 C484 194 480 198 474 198 L46 198 C42 198 40 194 40 190 Z" fill="url(#cb)"/>
        <path d="M146 130 C172 102 208 92 260 92 C318 92 352 108 374 130 Z" fill="url(#gl)"/>
        <path d="M262 94 L262 130" stroke="#ff8a2e" stroke-width="5"/>
        <path d="M70 168 L470 168" stroke="rgba(255,255,255,.35)" stroke-width="3"/>
        <rect x="440" y="150" width="34" height="12" rx="5" fill="#fff6c9"/>
        <rect x="50" y="152" width="22" height="10" rx="4" fill="#ff3b3b"/>
        <g><circle cx="140" cy="198" r="35" fill="#0b1220"/><circle cx="140" cy="198" r="19" fill="#cdd6ea"/><circle cx="140" cy="198" r="6" fill="#0b1220"/></g>
        <g><circle cx="394" cy="198" r="35" fill="#0b1220"/><circle cx="394" cy="198" r="19" fill="#cdd6ea"/><circle cx="394" cy="198" r="6" fill="#0b1220"/></g>
      </svg>
      <div class="chip c2">Secure<small>Passwords are hashed</small></div>
    </div>
  </div>
</section>

<section class="band">
  <div class="wrap">
    <div><b>24/7</b><span>Online access</span></div>
    <div><b>1 min</b><span>To create an account</span></div>
    <div><b>Safe</b><span>Hashed passwords</span></div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <h2 class="reveal">Why choose us</h2>
    <p class="sub reveal">A simple, safe and friendly website you can rely on.</p>
    <div class="grid4">
      <div class="feature reveal"><div class="ic">📝</div><h3>Easy sign up</h3><p>Register in less than a minute with a simple, guided form.</p></div>
      <div class="feature reveal"><div class="ic">✅</div><h3>Instant checks</h3><p>Your username and email are checked while you type.</p></div>
      <div class="feature reveal"><div class="ic">🔒</div><h3>Secure accounts</h3><p>Your password is protected and your data is never sold.</p></div>
      <div class="feature reveal"><div class="ic">💬</div><h3>Friendly support</h3><p>Reach us anytime through the contact form.</p></div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="wrap">
    <h2 class="reveal">How it works</h2>
    <p class="sub reveal">Three simple steps to get started.</p>
    <div class="grid4">
      <div class="feature reveal"><div class="num">1</div><h3>Create an account</h3><p>Fill in the registration form with your details.</p></div>
      <div class="feature reveal"><div class="num">2</div><h3>Log in</h3><p>Sign in and tick Remember me to stay logged in.</p></div>
      <div class="feature reveal"><div class="num">3</div><h3>Get in touch</h3><p>Ask questions through Contact or read our FAQ.</p></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="cta reveal">
      <h2>Ready to get started?</h2>
      <p>Create your free account today. It only takes a minute.</p>
      <a class="btn" href="register.php">Create account</a>
    </div>
  </div>
</section>
<?php require 'footer.php';
