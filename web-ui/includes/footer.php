 </div>

        <footer class="bg-dark text-white text-center text-lg-start" style="margin-top: 40px">
        <div class="container p-4">
            <div class="row">
            <div class="col-lg-6 col-md-12 mb-4 mb-md-0">
                <h5 class="text-uppercase">About Bookstore</h5>

                <p>
                We are your premier destination for books of all genres. Whether you're looking for the latest bestsellers, classic literature, or educational resources, we have something for everyone.
                </p>
            </div>

            <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                <h5 class="text-uppercase">Quick Links</h5>

                <ul class="list-unstyled mb-0">
                <li>
                    <a href="<?php echo APPURL; ?>/contact.php" class="text-white">Contact Us</a>
                </li>
                <li>
                    <a href="<?php echo APPURL; ?>/categories/index.php" class="text-white">Categories</a>
                </li>
                <li>
                    <a href="<?php echo APPURL; ?>/shopping/cart.php" class="text-white">Shopping Cart</a>
                </li>
                <li>
                   <?php if (isset($_SESSION['user_id'])) : ?>
                    <a href="<?php echo APPURL; ?>/shopping/wishlist.php" class="text-white">Wishlist</a>
                   <?php else : ?>
                     <a href="<?php echo APPURL; ?>/auth/login.php" class="text-white">Login</a>
                   <?php endif; ?>
                </li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                <h5 class="text-uppercase mb-0">Contact Info</h5>

                <ul class="list-unstyled">
                <li>
                    <a href="#!" class="text-white">123 Book St, Library City</a>
                </li>
                <li>
                    <a href="#!" class="text-white">support@bookstore.com</a>
                </li>
                <li>
                    <a href="#!" class="text-white">+1 234 567 890</a>
                </li>
                <li>
                   <div style="margin-top: 10px;">
                    <a href="#" class="text-white me-2"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white me-2"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white me-2"><i class="fab fa-instagram"></i></a>
                   </div>
                </li>
                </ul>
            </div>
            </div>
        </div>

        <div class="text-center p-3" style="background-color: rgba(0, 0, 0, 0.2);">
            © <?php echo date('Y'); ?> Copyright:
            <a class="text-white" href="#">Bookstore.com</a>
        </div>
        </footer>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
  </body>

</html>
