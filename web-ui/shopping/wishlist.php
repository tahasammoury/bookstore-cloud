<?php
session_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/api_client.php';

if (empty($_SESSION['jwt'])) {
    header('Location: ' . APPURL);
    exit;
}

$resp = api_request('GET', CART_SERVICE_URL . '/wishlist', null, $_SESSION['jwt']);
$products = $resp['ok'] ? ($resp['data']['items'] ?? []) : [];

require '../includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <h3 class="mt-5">My Wishlist</h3>
            <?php if (count($products) > 0) : ?>
            <table class="table mt-4">
                <thead>
                    <tr>
                        <th scope="col">Image</th>
                        <th scope="col">Name</th>
                        <th scope="col">Price</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product) : ?>
                    <tr>
                        <td>
                            <img src="<?php echo IMGURL; ?>/<?php echo e($product['pro_image']); ?>"
                                 width="60" alt="<?php echo e($product['pro_name']); ?>">
                        </td>
                        <td><?php echo e($product['pro_name']); ?></td>
                        <td>$<?php echo e((string)$product['pro_price']); ?></td>
                        <td>
                            <button class="btn btn-danger btn-sm btn-remove-wl"
                                    data-id="<?php echo (int)$product['id']; ?>">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else : ?>
                <div class="alert alert-info mt-4">Your wishlist is empty.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>

<script>
const JWT = "<?php echo e($_SESSION['jwt'] ?? ''); ?>";
const CART_SERVICE = "<?php echo e(CART_SERVICE_URL); ?>";

$(document).ready(function () {
    $(".btn-remove-wl").on('click', function () {
        var id = $(this).data('id');
        var $row = $(this).closest('tr');
        $.ajax({
            type: "DELETE",
            url: CART_SERVICE + "/wishlist/" + id,
            headers: { "Authorization": "Bearer " + JWT },
            success: function () {
                $row.remove();
            },
            error: function () {
                alert("Error removing from wishlist.");
            }
        });
    });
});
</script>
