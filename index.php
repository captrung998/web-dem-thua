<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tool Cào Dữ Liệu Thửa Đất</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; padding-top: 50px; }
        .card { box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        #logArea { font-family: monospace; font-size: 13px; height: 250px; resize: none; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card p-4">
                <h3 class="text-center text-primary mb-4">🌐 Tool Cào Dữ Liệu Thửa Đất (PHP Version)</h3>
                <p class="text-muted text-center">Lưu ý: Bạn phải chạy Tool này trên cùng trình duyệt (hoặc tab) đã đăng nhập vào hệ thống mục tiêu để không bị lỗi Xác thực (Token).</p>
                
                <hr>

                <div class="mb-3">
                    <label for="maXa" class="form-label fw-bold">📍 Nhập vào mã xã:</label>
                    <input type="text" class="form-control" id="maXa" placeholder="Ví dụ: 25432">
                </div>

                <button id="btnStart" class="btn btn-primary w-100 fw-bold py-2">🚀 Bắt đầu cào dữ liệu</button>

                <div class="mt-4 d-none" id="progressContainer">
                    <div class="d-flex justify-content-between mb-1">
                        <span id="statusText" class="fw-bold text-secondary">Đang chuẩn bị...</span>
                        <span id="progressPercent" class="fw-bold text-primary">0%</span>
                    </div>
                    <div class="progress" style="height: 20px;">
                        <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="form-label fw-bold">📋 Nhật ký tiến trình (Logs):</label>
                    <textarea id="logArea" class="form-control" readonly placeholder="Tiến trình cào dữ liệu sẽ hiển thị tại đây..."></textarea>
                </div>

                <div id="downloadArea" class="mt-4 d-none text-center">
                    <div class="alert alert-success">🎉 Cào hoàn tất! File đã được gộp và lưu trên hệ thống.</div>
                    <a id="btnDownload" href="#" class="btn btn-success fw-bold px-4 py-2">📥 Tải file Excel Kết Quả</a>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnStart').addEventListener('click', async function() {
    const maXa = document.getElementById('maXa').value.trim();
    if (!maXa) {
        alert('Vui lòng nhập mã xã!');
        return;
    }

    // Reset giao diện
    this.disabled = true;
    document.getElementById('progressContainer').classList.remove('d-none');
    document.getElementById('downloadArea').classList.add('d-none');
    const logArea = document.getElementById('logArea');
    logArea.value = '';
    
    let logs = [];
    let allData = [];

    // Lấy Token xác thực từ trang web (nếu có nhúng script này trực tiếp trên trang bằng DevTools)
    const tokenInput = document.querySelector('input[name="__RequestVerificationToken"]');
    const token = tokenInput ? tokenInput.value : '';

    // Hàm delay mô phỏng time.sleep() trong python
    const delay = ms => new Promise(res => setTimeout(res, ms));

    for (let i = 0; i < 200; i++) {
        let soTo = (i + 1).toString();
        let percent = Math.round(((i + 1) / 200) * 100);

        // Cập nhật giao diện UI
        document.getElementById('statusText').innerText = `🔄 Đang cào tờ số ${soTo}/200...`;
        document.getElementById('progressBar').style.width = `${percent}%`;
        document.getElementById('progressPercent').innerText = `${percent}%`;

        try {
            // Gửi request trực tiếp đến API của hệ thống
            let response = await fetch('/dc/TaiSanAjax/GetBanDoThuaDatPackage', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json;charset=UTF-8',
                    '__requestverificationtoken': token
                },
                body: JSON.stringify({
                    request: {
                        xaId: maXa,
                        soThuTuThua: '',
                        soHieuToBanDo: soTo,
                        userId: 0,
                        createdDate: null,
                        sortField: 'CreatedDate',
                        sortDirection: 0
                    },
                    start: 0,
                    length: 500
                })
            });

            let resText = await response.text();
            let data = JSON.parse(resText);

            if (!data.value || data.value.length === 0) {
                logs.push(`ℹ️ Tờ ${soTo}: Không có số tờ này hoặc hết dữ liệu.`);
                logArea.value = logs.join('\n');
                logArea.scrollTop = logArea.scrollHeight;

                if (i < 100) {
                    continue; 
                } else {
                    break; // Dừng vòng lặp nếu vượt quá 100 tờ mà không có dữ liệu
                }
            }

            let sothua = 0;
            data.value.forEach(d => {
                sothua += d.tongSoThua;
                allData.push({
                    packageId: d.packageId,
                    maXa: d.maXa,
                    tongSoThua: d.tongSoThua,
                    tenNguoiTao: d.tenNguoiTao
                });
            });

            logs.push(`✅ Đã cào xong tờ ${soTo}, tổng số thửa: ${sothua}`);
            logArea.value = logs.join('\n');
            logArea.scrollTop = logArea.scrollHeight;

        } catch (error) {
            logs.push(`❌ Lỗi tại tờ ${soTo}: ${error.message}`);
            logArea.value = logs.join('\n');
        }

        // Nghỉ 5 giây tránh quá tải hệ thống giống đoạn code Python gốc của bạn
        await delay(5000);
    }

    document.getElementById('statusText').innerText = `🏁 Đang xử lý lưu file Excel...`;

    // Gửi toàn bộ dữ liệu cào được lên server PHP để lưu/gộp vào file Excel
    if (allData.length > 0) {
        fetch('save_excel.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ maXa: maXa, data: allData })
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                document.getElementById('statusText').innerText = `🏁 Đã hoàn thành!`;
                document.getElementById('btnDownload').href = result.file_url;
                document.getElementById('downloadArea').classList.remove('d-none');
            } else {
                alert('Lỗi lưu file tại Server PHP: ' + result.message);
            }
        })
        .catch(err => alert('Lỗi kết nối Server PHP: ' + err.message));
    } else {
        alert('Không thu thập được dữ liệu nào hợp lệ.');
    }

    document.getElementById('btnStart').disabled = false;
});
</script>

</body>
</html>