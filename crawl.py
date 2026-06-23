from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.chrome.service import Service
from webdriver_manager.chrome import ChromeDriverManager
import time
import json
import pandas as pd
import os
import sys


options = Options()
options.debugger_address = "127.0.0.1:9222"
# options.add_argument("--headless")  # bỏ comment nếu muốn chạy ẩn

driver = webdriver.Chrome(options=options)
url = "https://cth.mplis.gov.vn/dc/DonDangKy/CapNhatHinhTheThuaDatV2"
# roor_path = 'C:'
# # path = os.getcwd()
# os_path = 

# os.system(f'C:\Program Files\Google\Chrome\Application\chrome.exe --remote-debugging-port=9222 --user-data-dir="'+path+'"')

# # os.system(r'"C:\Program Files\Google\Chrome\Application\chrome.exe"')

def fetch_value(soTo, maXa):
    responses = driver.execute_async_script("""
        const done = arguments[0];

        fetch('/dc/TaiSanAjax/GetBanDoThuaDatPackage', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json;charset=UTF-8',
                '__requestverificationtoken':
                    document.querySelector('input[name="__RequestVerificationToken"]')?.value || ''
            },
            body: JSON.stringify({
                request:{
                    xaId:'"""+maXa+"""',
                    soThuTuThua:'',
                    soHieuToBanDo:'"""+soTo+"""',
                    userId:0,
                    createdDate:null,
                    sortField:'CreatedDate',
                    sortDirection:0
                },
                start:0,
                length:500
            })
        })
        .then(r => r.text())
        .then(done)
        .catch(e => done(String(e)));""")


    return json.loads(responses)






data_frame = []

maXa = 0
# while True:
#     maXa = input("Nhập vào mã xã: ")
#     while True:
#         soTo = 0
#         print("Nhập q để thoát và lưu")
        
#         soTo = input("Nhập vào số tờ: ")


#         if soTo == 'q':
#             if not os.path.exists(maXa+'.xlsx'):
#                 df = pd.DataFrame(data_frame)
#                 df = df.drop_duplicates(subset=["packageId"])
#                 df.to_excel(maXa+'.xlsx', index=False)
#                 print("đã lưu file!!!")
#             else:
#                 df_old = pd.read_excel(maXa+'.xlsx')
#                 df = pd.DataFrame(data_frame)
#                 df_all = pd.concat([df_old, df], ignore_index=True)
#                 df_all = df_all.drop_duplicates(subset=["packageId"])
#                 df_all.to_excel(maXa+'.xlsx', index=False)
#                 print("đã lưu file!!!")
#             sys.exit(0)
#         data = fetch_value(soTo, maXa)
#         if len(data['value']) == 0:
#             print("không có số tờ này hoặc xã không đúng")
#             break

#         sothua = 0
#         for d in data['value']:
#             sothua += d['tongSoThua']
#             result = {'packageId' : d['packageId'], 'maXa' : d['maXa'], 'tongSoThua' : d['tongSoThua'], 'tenNguoiTao' : d['tenNguoiTao']}
#             data_frame.append(result)
#         print("đã cào được tờ {}, tổng số thửa: {}".format(soTo, sothua))
#         time.sleep(5)




maXa = input("Nhập vào mã xã: ")

for i in range(200):
    soTo = str(i+1)
    data = fetch_value(soTo, maXa)
    if len(data['value']) == 0:
        print("không có số tờ này hoặc xã không đúng")
        if i < 100: continue
        else: sys.exit(0)
    sothua = 0
    for d in data['value']:
        sothua += d['tongSoThua']
        result = {'packageId' : d['packageId'], 'maXa' : d['maXa'], 'tongSoThua' : d['tongSoThua'], 'tenNguoiTao' : d['tenNguoiTao']}
        data_frame.append(result)
    print("đã cào được tờ {}, tổng số thửa: {}".format(soTo, sothua))
    time.sleep(5)


if not os.path.exists(maXa+'.xlsx'):
    df = pd.DataFrame(data_frame)
    df = df.drop_duplicates(subset=["packageId"])
    df.to_excel(maXa+'.xlsx', index=False)
    print("đã lưu file!!!")
else:
    df_old = pd.read_excel(maXa+'.xlsx')
    df = pd.DataFrame(data_frame)
    df_all = pd.concat([df_old, df], ignore_index=True)
    df_all = df_all.drop_duplicates(subset=["packageId"])
    df_all.to_excel(maXa+'.xlsx', index=False)
    print("đã lưu file!!!")
sys.exit(0)




# "C:\Program Files\Google\Chrome\Application\chrome.exe" --remote-debugging-port=9222 --user-data-dir="C:\selenium_profile"


# pyinstaller --onefile --collect-all selenium crawl.py

