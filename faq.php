<?php
require 'config.php';
$title = 'FAQ';
require 'header.php';
?>
<details open>
  <summary>Do I need an account to see cars?</summary>
  <p>No. Anyone can browse cars. You only need an account to place an order.</p>
</details>
<details>
  <summary>How do I register?</summary>
  <p>Open the Register page, fill in the form and press Register. It takes less than a minute.</p>
</details>
<details>
  <summary>How can I search for a car?</summary>
  <p>On the Cars page, use the search box, brand filter, price range and sorting options.</p>
</details>
<details>
  <summary>How do I know if a car is available?</summary>
  <p>Every car shows a green Available or red Sold label on its card and details page.</p>
</details>
<details>
  <summary>Can I cancel an order?</summary>
  <p>Yes. You can send a cancellation request from your dashboard.</p>
</details>
<details>
  <summary>Is my password safe?</summary>
  <p>Yes. Passwords are stored as secure hashes, so nobody can read them.</p>
</details>
<?php require 'footer.php';
