<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (!isset($_GET['id'])) {
    header('Location: ' . APPURL . '/404.php');
    exit;
}
$id = (int)$_GET['id'];

$prodResp = api_request('GET', CATALOG_SERVICE_URL . '/products/' . $id . '?status=1');
if (!$prodResp['ok']) {
    header('Location: ' . APPURL . '/404.php');
    exit;
}
$product = $prodResp['data']['product'];

$inCart = false;
$inWishlist = false;
if (!empty($_SESSION['jwt'])) {
    $cartCheck = api_request('GET', CART_SERVICE_URL . '/cart/check/' . $id, null, $_SESSION['jwt']);
    $inCart = $cartCheck['ok'] && !empty($cartCheck['data']['in_cart']);

    $wlCheck = api_request('GET', CART_SERVICE_URL . '/wishlist/check/' . $id, null, $_SESSION['jwt']);
    $inWishlist = $wlCheck['ok'] && !empty($wlCheck['data']['in_wishlist']);
}

require '../includes/header.php';
?>
<div class="row d-flex justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="row">
                <div class="col-md-6">
                    <div class="images p-3">
                        <div class="text-center p-4">
                            <img id="main-image" src="<?php echo IMGURL; ?>/<?php echo e($product['image']); ?>" width="250" />
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="product p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <a href="<?php echo APPURL; ?>" class="ml-1 btn btn-primary"><i class="fa fa-long-arrow-left"></i> Back</a>
                            </div>
                            <i class="fa fa-shopping-cart text-muted"></i>
                        </div>
                        <div class="mt-4 mb-3">
                            <h5 class="text-uppercase"><?php echo e($product['name']); ?></h5>
                            <div class="price d-flex flex-row align-items-center">
                                <span class="act-price"><?php echo e((string)$product['price']); ?>$</span>
                            </div>
                        </div>
                        <p class="about"><?php echo e($product['description']); ?></p>

                        <?php if (!empty($_SESSION['jwt'])) : ?>
                        <div class="cart mt-4 align-items-center">
                            <form id="add_cart_form">
                                <input type="hidden" name="pro_id" value="<?php echo (int)$product['id']; ?>">
                                <input type="hidden" name="pro_name" value="<?php echo e($product['name']); ?>">
                                <input type="hidden" name="pro_image" value="<?php echo e(trim((string)$product['image'])); ?>">
                                <input type="hidden" name="pro_price" value="<?php echo (int)$product['price']; ?>">
                                <input type="hidden" name="pro_amount" value="1">
                                <input type="hidden" name="pro_file" value="<?php echo e($product['file']); ?>">

                                <?php if ($inCart) : ?>
                                    <button type="button" class="btn btn-primary text-uppercase mr-2 px-4" disabled>
                                        <i class="fas fa-shopping-cart"></i> Added to cart
                                    </button>
                                <?php else : ?>
                                    <button id="add_cart_btn" type="submit" class="btn btn-primary text-uppercase mr-2 px-4">
                                        <i class="fas fa-shopping-cart"></i> Add to cart
                                    </button>
                                <?php endif; ?>
                            </form>

                            <form id="add_wl_form" class="d-inline">
                                <input type="hidden" name="pro_id" value="<?php echo (int)$product['id']; ?>">
                                <input type="hidden" name="pro_name" value="<?php echo e($product['name']); ?>">
                                <input type="hidden" name="pro_image" value="<?php echo e(trim((string)$product['image'])); ?>">
                                <input type="hidden" name="pro_price" value="<?php echo (int)$product['price']; ?>">

                                <?php if ($inWishlist) : ?>
                                    <button type="button" class="btn btn-secondary text-uppercase mr-2 px-4" disabled>
                                        <i class="fas fa-heart"></i> In Wishlist
                                    </button>
                                <?php else : ?>
                                    <button id="wishlist_btn" type="submit" class="btn btn-primary text-uppercase mr-2 px-4">
                                        <i class="fas fa-heart"></i> Add to wishlist
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                        <?php else : ?>
                            <a href="<?php echo APPURL; ?>/auth/login.php" class="btn btn-primary mt-4">Login to purchase</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>

<script>
const JWT = "<?php echo e($_SESSION['jwt'] ?? ''); ?>";
// All cart/wishlist AJAX goes through the web-ui proxy (same origin → no CORS issues in Docker)
const CART_PROXY = "<?php echo e(APPURL); ?>/api/cart.php?path=";
const APP_URL    = "<?php echo e(APPURL); ?>";

<?php if (!empty($_SESSION['jwt'])) : ?>
$(document).ready(function() {

    $("#add_cart_form").on("submit", function(e) {
        e.preventDefault();
        const data = {
            pro_id: parseInt($('[name=pro_id]', this).val()),
            pro_name: $('[name=pro_name]', this).val(),
            pro_image: $('[name=pro_image]', this).val(),
            pro_price: parseInt($('[name=pro_price]', this).val()),
            pro_amount: 1,
            pro_file: $('[name=pro_file]', this).val()
        };
        $.ajax({
            type: "POST",
            url: CART_PROXY + "/cart",
            data: JSON.stringify(data),
            contentType: "application/json",
            headers: { "Authorization": "Bearer " + JWT },
            success: function(resp) {
                alert("Added to cart successfully");
                $("#add_cart_btn").html("<i class='fas fa-shopping-cart'></i> Added to cart").prop("disabled", true);
            },
            error: function(xhr) {
                const r = xhr.responseJSON || {};
                if (r.already_in_cart) {
                    alert("Already in cart");
                    $("#add_cart_btn").html("<i class='fas fa-shopping-cart'></i> Added to cart").prop("disabled", true);
                } else {
                    alert("Error: " + (r.error || "Could not add to cart"));
                }
            }
        });
    });

    $("#add_wl_form").on("submit", function(e) {
        e.preventDefault();
        const data = {
            pro_id: parseInt($('[name=pro_id]', this).val()),
            pro_name: $('[name=pro_name]', this).val(),
            pro_image: $('[name=pro_image]', this).val(),
            pro_price: parseInt($('[name=pro_price]', this).val())
        };
        $.ajax({
            type: "POST",
            url: CART_PROXY + "/wishlist",
            data: JSON.stringify(data),
            contentType: "application/json",
            headers: { "Authorization": "Bearer " + JWT },
            success: function(resp) {
                alert("Added to wishlist successfully");
                $("#wishlist_btn").html("<i class='fas fa-heart'></i> In Wishlist").addClass("disabled").prop("disabled", true);
            },
            error: function(xhr) {
                const r = xhr.responseJSON || {};
                if (r.already_in_wishlist) {
                    alert("Already in wishlist");
                    $("#wishlist_btn").prop("disabled", true);
                } else {
                    alert("Error: " + (r.error || "Could not add to wishlist"));
                }
            }
        });
    });
});
<?php endif; ?>
</script>
