<?php
require_once 'config/db.php';
start_secure_session();

header('Content-Type: application/json');

// Ensure cart session is initialized
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Decode JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
    exit;
}

$action = isset($input['action']) ? $input['action'] : '';
$book_id = isset($input['book_id']) ? (int)$input['book_id'] : 0;
$quantity = isset($input['quantity']) ? (int)$input['quantity'] : 1;

if ($book_id <= 0 && $action !== 'count') {
    echo json_encode(['success' => false, 'message' => 'Invalid book specified.']);
    exit;
}

switch ($action) {
    case 'add':
        try {
            // Check current stock levels
            $stmt = $pdo->prepare("SELECT stock FROM books WHERE id = ?");
            $stmt->execute([$book_id]);
            $book = $stmt->fetch();
            
            if (!$book) {
                echo json_encode(['success' => false, 'message' => 'Book not found.']);
                exit;
            }
            
            $currentInCart = isset($_SESSION['cart'][$book_id]) ? $_SESSION['cart'][$book_id] : 0;
            $newQty = $currentInCart + $quantity;
            
            if ($newQty > $book['stock']) {
                echo json_encode(['success' => false, 'message' => "Only {$book['stock']} units available in stock."]);
                exit;
            }
            
            $_SESSION['cart'][$book_id] = $newQty;
            $cartCount = array_sum($_SESSION['cart']);
            echo json_encode(['success' => true, 'cart_count' => $cartCount]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error.']);
        }
        break;
        
    case 'update':
        try {
            $stmt = $pdo->prepare("SELECT stock FROM books WHERE id = ?");
            $stmt->execute([$book_id]);
            $book = $stmt->fetch();
            
            if (!$book) {
                echo json_encode(['success' => false, 'message' => 'Book not found.']);
                exit;
            }
            
            if ($quantity > $book['stock']) {
                echo json_encode(['success' => false, 'message' => "Only {$book['stock']} units available in stock."]);
                exit;
            }
            
            $_SESSION['cart'][$book_id] = $quantity;
            echo json_encode(['success' => true]);
        } catch (\Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error.']);
        }
        break;
        
    case 'remove':
        if (isset($_SESSION['cart'][$book_id])) {
            unset($_SESSION['cart'][$book_id]);
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'count':
        $cartCount = array_sum($_SESSION['cart']);
        echo json_encode(['success' => true, 'cart_count' => $cartCount]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}
?>
