<?php
header('Content-Type: application/json');

$inputData = json_decode(file_get_contents('php://input'), true);

if (!$inputData || !isset($inputData['maXa']) || !isset($inputData['data'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

$maXa = $inputData['maXa'];
$newData = $inputData['data'];

// Đổi đuôi thành .xls (Excel vẫn đọc hiểu cấu trúc HTML Table bên trong)
$fileName = $maXa . '.xls'; 
$filePath = __DIR__ . '/' . $fileName;

$existingData = [];

// 1. Đọc dữ liệu cũ nếu file đã tồn tại (Phân tích cú pháp bảng HTML đơn giản)
if (file_exists($filePath)) {
    $htmlContent = file_get_contents($filePath);
    // Sử dụng Regex để bóc tách các hàng dữ liệu cũ (tr)
    preg_match_all('/<tr><td>(.*?)<\/td><td>(.*?)<\/td><td>(.*?)<\/td><td>(.*?)<\/td><\/tr>/', $htmlContent, $matches, PREG_SET_ORDER);
    
    foreach ($matches as $match) {
        $existingData[$match[1]] = [
            'packageId'   => $match[1],
            'maXa'        => $match[2],
            'tongSoThua'  => (int)$match[3],
            'tenNguoiTao' => $match[4]
        ];
    }
}

// 2. Gộp dữ liệu mới vào dữ liệu cũ (Tự động loại bỏ trùng packageId)
foreach ($newData as $item) {
    $existingData[$item['packageId']] = $item;
}

// 3. Tạo nội dung file dưới dạng bảng HTML chuẩn mã hóa UTF-8 để Excel đọc không lỗi font
$excelHtml = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
$excelHtml .= '<head><meta charset="utf-8"></head><body>';
$excelHtml .= '<table border="1">';
$excelHtml .= '<tr><th style="background-color:#eee;">packageId</th><th style="background-color:#eee;">maXa</th><th style="background-color:#eee;">tongSoThua</th><th style="background-color:#eee;">tenNguoiTao</th></tr>';

foreach ($existingData as $data) {
    $excelHtml .= "<tr>";
    $excelHtml .= "<td>" . htmlspecialchars($data['packageId']) . "</td>";
    $excelHtml .= "<td>" . htmlspecialchars($data['maXa']) . "</td>";
    $excelHtml .= "<td>" . (int)$data['tongSoThua'] . "</td>";
    $excelHtml .= "<td>" . htmlspecialchars($data['tenNguoiTao']) . "</td>";
    $excelHtml .= "</tr>";
}

$excelHtml .= '</table></body></html>';

// 4. Lưu file xuống đĩa
if (file_put_contents($filePath, $excelHtml)) {
    // Cập nhật lại giao diện index.php một chút để nhận đúng file .xls
    echo json_encode([
        'success' => true,
        'file_url' => $fileName
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Không thể ghi file vào thư mục']);
}