</main>
<footer class="site-footer">
  <div class="cols">
    <div>
      <h4>CarManagement</h4>
      <p>A simple and secure website to create your account and stay in touch.</p>
    </div>
    <div>
      <h4>Explore</h4>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="about.php">About Us</a></li>
        <li><a href="faq.php">FAQ</a></li>
      </ul>
    </div>
    <div>
      <h4>Support</h4>
      <ul>
        <li><a href="contact.php">Contact Us</a></li>
        <li><a href="feedback.php">Feedback</a></li>
      </ul>
    </div>
    <div>
      <h4>Legal</h4>
      <ul>
        <li><a href="terms.php">Terms &amp; Conditions</a></li>
        <li><a href="privacy.php">Privacy Policy</a></li>
      </ul>
    </div>
  </div>
  <div class="copy">&copy; <?= date('Y') ?> Car Management. All rights reserved.</div>
</footer>
<script>
document.documentElement.classList.add('js');

// reveal elements when they scroll into view
const io = new IntersectionObserver(items => {
  items.forEach(i => { if (i.isIntersecting) { i.target.classList.add('in'); io.unobserve(i.target); } });
}, { threshold: .15 });
document.querySelectorAll('.reveal').forEach(el => io.observe(el));
</script>
</body>
</html>
