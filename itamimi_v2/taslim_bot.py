#!/usr/bin/env python3
# taslim_bot.py
# Automates shipment creation on 3lsare3-eg.com
# Must be called from admin_orders.php after approval
#all thaT CODE IS MADE BY MARWAN AHMED MOHAMED AHMED 

import json, time, sys, os, traceback
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# ---------- CONFIG ----------
CHROMEDRIVER_PATH = os.path.join(os.path.dirname(__file__), "chromedriver.exe")
LOGIN_URL = "https://3lsare3-eg.com/admin-area/login.php"
ADD_URL = "https://3lsare3-eg.com/admin-area/shippings.php?action=add"

USERNAME = os.environ.get("TASLIM_USER", "01008179188")
PASSWORD = os.environ.get("TASLIM_PASS", "101520")
WAIT_TIME = 15

# ---------- helpers ----------
def load_order(path="current_order.json"):
    if not os.path.exists(path):
        raise FileNotFoundError(f"{path} not found.")
    with open(path, "r", encoding="utf-8") as f:
        return json.load(f)

def safe_get(dct, *keys, default=""):
    for k in keys:
        if isinstance(dct, dict) and k in dct:
            return dct[k]
    return default

def log(*args):
    print(*args, file=sys.stderr, flush=True)

# ---------- main ----------
def main():
    result = {"success": False}
    driver = None
    try:
        log("🚀 Starting taslim_bot.py")
        order = load_order("current_order.json")
        log("Loaded order:", json.dumps(order, ensure_ascii=False))

        phone = safe_get(order, "phone", "phone_1", "mobile")
        phone2 = safe_get(order, "phone2", "phone_2", "mobile2", default="")
        customer_name = safe_get(order, "customer_name", "client_name", "name", default="")
        address = safe_get(order, "address", default="")
        area = safe_get(order, "area", default="")
        product = safe_get(order, "product", default={})
        product_name = safe_get(product, "name", "product_name", default=order.get("product_name",""))
        product_price = safe_get(product, "price", "product_price", "price", default=order.get("price",""))

        service = Service(CHROMEDRIVER_PATH)
        options = webdriver.ChromeOptions()
        options.add_argument("--no-sandbox")
        options.add_argument("--disable-dev-shm-usage")
        # options.add_argument("--headless")  # uncomment for headless mode

        driver = webdriver.Chrome(service=service, options=options)
        wait = WebDriverWait(driver, WAIT_TIME)

        # 1) login
        driver.get(LOGIN_URL)
        email_el = wait.until(EC.presence_of_element_located((By.NAME, "email")))
        pass_el = driver.find_element(By.NAME, "password")
        email_el.send_keys(USERNAME)
        pass_el.send_keys(PASSWORD)
        driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
        wait.until(EC.url_contains("/admin-area/index.php"))

        # 2) open add shipment
        driver.get(ADD_URL)
        wait.until(EC.presence_of_element_located((By.NAME, "client_name")))

        # 3) fill fields
        driver.find_element(By.NAME, "client_name").send_keys(customer_name)
        driver.find_element(By.ID, "phone_1").send_keys(phone)
        if phone2:
            driver.find_element(By.ID, "phone_2").send_keys(phone2)
        driver.find_element(By.NAME, "address").send_keys(address)

        try:
            driver.find_element(By.NAME, "product_name").send_keys(product_name)
        except:
            pass
        try:
            driver.find_element(By.NAME, "price").send_keys(str(product_price))
        except:
            pass

        # 🚨 NOTE: Area selection may need manual Select2 handling
        log(f"⚠ Area '{area}' not auto-selected. You may need to handle Select2 manually.")

        # 4) submit form
        submit_btn = driver.find_element(By.CSS_SELECTOR, "button.submit-btn")
        driver.execute_script("arguments[0].click();", submit_btn)

        time.sleep(2)
        ref = "REF-" + str(int(time.time()))
        result = {"success": True, "reference": ref}

    except Exception as ex:
        tb = traceback.format_exc()
        log("❌ Error:", str(ex))
        result = {"success": False, "error": str(ex), "trace": tb}

    finally:
        if driver:
            driver.quit()
        print(json.dumps(result, ensure_ascii=False))
        sys.stdout.flush()

if __name__ == "__main__":
    main()
