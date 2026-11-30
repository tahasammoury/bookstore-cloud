<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

$allProducts = [];
if (!empty($_SESSION['jwt'])) {
    $resp = api_request('GET', CART_SERVICE_URL . '/cart', null, $_SESSION['jwt']);
    if ($resp['ok']) {
        $allProducts = $resp['data']['items'] ?? [];
    }
}

require '../includes/header.php';
?>

<div class="row d-flex justify-content-center align-items-center h-100 mt-5">
  <div class="col-12">
    <div class="card card-registration card-registration-2" style="border-radius: 15px;">
      <div class="card-body p-0">
        <div class="row g-0">

          <!-- LEFT: Cart Items -->
          <div class="col-lg-8">
            <div class="p-5">
              <div class="d-flex justify-content-between align-items-center mb-5">
                <h1 class="fw-bold mb-0 text-black">Shopping Cart</h1>
              </div>

              <table class="table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Update</th>
                    <th><button class="delete-all btn btn-danger text-white">Clear</button></th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($_SESSION['jwt'])) foreach ($allProducts as $product) : ?>
                  <tr>
                    <td><?php echo (int)$product['pro_id']; ?></td>
                    <td>
                      <img width="100" height="100"
                          src="<?php echo IMGURL; ?>/<?php echo e(trim((string)$product['pro_image'])); ?>"
                          class="img-fluid rounded-3"
                          alt="<?php echo e($product['pro_name']); ?>">
                    </td>
                    <td><?php echo e($product['pro_name']); ?></td>
                    <td class="pro_price"><?php echo (int)$product['pro_price']; ?></td>
                    <td>
                      <input min="1"
                             value="<?php echo (int)$product['pro_amount']; ?>"
                             type="number"
                             class="form-control form-control-sm pro_amount">
                    </td>
                    <td class="total_price">0$</td>
                    <td>
                      <button class="btn btn-warning text-white btn-update"
                              value="<?php echo (int)$product['pro_id']; ?>">
                        <i class="fas fa-pen"></i>
                      </button>
                    </td>
                    <td>
                      <button class="btn btn-danger text-white btn-delete"
                              value="<?php echo (int)$product['pro_id']; ?>">
                        <i class="fas fa-trash-alt"></i>
                      </button>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

              <a href="<?php echo APPURL; ?>" class="btn btn-success text-white">
                <i class="fas fa-arrow-left"></i> Continue Shopping
              </a>
            </div>
          </div>

          <!-- RIGHT: Summary -->
          <div class="col-lg-4 bg-grey">
            <div class="p-5">
              <h3 class="fw-bold mb-5 mt-2 pt-1">Summary</h3>
              <hr class="my-4">
              <div class="d-flex justify-content-between mb-5">
                <h5 class="text-uppercase">Total price</h5>
                <h5 class="full_price"></h5>
              </div>
              <form id="checkout_form" method="POST" action="<?php echo APPURL; ?>/shopping/checkout.php">
                <input class="inp_price" name="price" type="hidden">
                <button type="submit" class="btn btn-dark btn-block btn-lg checkout" style="display:none">Checkout</button>
              </form>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<?php require '../includes/footer.php'; ?>

<script>
const JWT = "<?php echo e($_SESSION['jwt'] ?? ''); ?>";
// All cart AJAX goes through web-ui proxy (same origin → no CORS in Docker)
const CART_PROXY = "<?php echo e(APPURL); ?>/api/cart.php?path=";

$(document).ready(function () {

    function calculateFullPrice() {
        var sum = 0.0;
        $('.total_price').each(function () {
            var price = parseFloat($(this).text().replace('$', ''));
            if (!isNaN(price)) sum += price;
        });
        $(".full_price").html(sum.toFixed(2) + "$");
        $(".inp_price").val(sum.toFixed(2));
        if (sum > 0) $(".checkout").show();
        else $(".checkout").hide();
    }

    function calculateInitialTotals() {
        $(".pro_amount").each(function () {
            var $el = $(this).closest('tr');
            var qty = parseFloat($el.find(".pro_amount").val());
            var price = parseFloat($el.find(".pro_price").text());
            $el.find(".total_price").html((qty * price) + '$');
        });
        calculateFullPrice();
    }

    $(".pro_amount").on('input mouseup', function () {
        var $el = $(this).closest('tr');
        var qty = parseFloat($el.find(".pro_amount").val());
        var price = parseFloat($el.find(".pro_price").text());
        $el.find(".total_price").html((qty * price) + '$');
        calculateFullPrice();
    });

    $(".delete-all").on('click', function (e) {
        e.preventDefault();
        $.ajax({
            type: "DELETE",
            url: CART_PROXY + "/cart",
            headers: { "Authorization": "Bearer " + JWT },
            success: function () {
                alert("Cart cleared!");
                location.reload();
            },
            error: function () { alert("Error clearing cart."); }
        });
    });

    $(".btn-delete").on('click', function (e) {
        e.preventDefault();
        var pro_id = $(this).val();
        var $row = $(this).closest('tr');
        $.ajax({
            type: "DELETE",
            url: CART_PROXY + "/cart/" + pro_id,
            headers: { "Authorization": "Bearer " + JWT },
            success: function () {
                alert("Product deleted!");
                $row.remove();
                calculateFullPrice();
            },
            error: function () { alert("Error deleting item."); }
        });
    });

    $(".btn-update").on('click', function (e) {
        e.preventDefault();
        var pro_id = $(this).val();
        var $el = $(this).closest('tr');
        var qty = $el.find(".pro_amount").val();
        $.ajax({
            type: "PUT",
            url: CART_PROXY + "/cart/" + pro_id,
            data: JSON.stringify({ pro_amount: parseInt(qty) }),
            contentType: "application/json",
            headers: { "Authorization": "Bearer " + JWT },
            success: function () {
                alert("Cart updated!");
                location.reload();
            },
            error: function () { alert("Error updating cart."); }
        });
    });

    calculateInitialTotals();
});
</script>
