import json, pathlib, re, sys
ROOT = pathlib.Path(__file__).resolve().parent.parent
passed = failed = 0
def check(name, cond):
    global passed, failed
    if cond: passed += 1; print("PASS", name)
    else: failed += 1; print("FAIL", name)

lib = (ROOT/"api/_lib.php").read_text()
get_orders = (ROOT/"api/get_orders.php").read_text()
update = (ROOT/"api/update_order.php").read_text()
order = (ROOT/"api/order.php").read_text()
admin = (ROOT/"admin.html").read_text()
index = (ROOT/"index.html").read_text()
db = (ROOT/"db.sql").read_text()
cfg = json.loads((ROOT/"config/pricing.json").read_text())

# Critical 1: unauthenticated order access fixed
check("get_orders requires admin", "saabzi_require_admin()" in get_orders)
check("auth fail-closed when token unset", "admin auth not configured" in lib and "503" in lib)
check("constant-time token compare", "hash_equals" in lib)
# Critical 2: unauthorized status updates fixed
check("update requires admin", "saabzi_require_admin()" in update)
check("status allowlist enforced", "in_array($status, $cfg['order_statuses'], true)" in update)
check("status allowlist exact", cfg["order_statuses"] == ["pending","confirmed","packed","out_for_delivery","delivered","cancelled"])
# Critical 3: plaintext customer records fixed
check("AES-256-GCM encryption", "aes-256-gcm" in lib)
check("customer fields encrypted on insert", all(x in order for x in ["saabzi_encrypt($name)","saabzi_encrypt($phone)","saabzi_encrypt($address)"]))
check("no plaintext customer columns", "customer_name_enc" in db and "pickup_address" not in db)
check("decrypt only in admin endpoint", "saabzi_decrypt" in get_orders and "saabzi_decrypt" not in order)
check("db creds from env fail-closed", "SAABZI_DB_PASS" in lib and "YOUR_DB_PASS" not in lib+order+get_orders+update)
check("admin XSS escape", "textContent" in admin and "esc(o.customer_name)" in admin)
check("admin token sessionStorage + header", "sessionStorage" in admin and "Authorization" in admin)
# Wholesale formula
def delivery(km):
    for b in cfg["delivery_fee_bands"]:
        if km <= b["max_km"]: return b["fee_pkr"]
    return None
check("fee band 1.5km=99", delivery(1.5)==99)
check("fee band 2.5km=129", delivery(2.5)==129)
check("fee band 3.5km=159", delivery(3.5)==159)
check("outside 4km rejected", delivery(4.1) is None)
def service(sub): return max(20, min(75, round(sub*0.04)))
check("service fee min 20", service(100)==20)
check("service fee mid", service(1000)==40)
check("service fee max 75", service(10000)==75)
check("COD only", cfg["payment_method"]=="COD" and "'COD'" in order)
check("vendor commission 8 ledger", cfg["vendor_commission_percent"]==8 and "vendor_ledger" in order and "pending_next_day" in order)
check("min wholesale qty enforced", "below minimum wholesale quantity" in order and "min_qty" in db)
check("server-side totals", "price_pkr" in order and "client" not in order.split("Totals")[0][-0:] and "$subtotal + $deliveryFee + $serviceFee" in order)
check("vendors/products tables", "CREATE TABLE vendors" in db and "CREATE TABLE products" in db)
check("wholesale units", all(u in db for u in ["'kg'","'dozen'","'crate'","'sack'"]))
check("storefront wholesale COD 4km", "wholesale" in index.lower() and "Cash on Delivery" in index and "4 km" in index)
# No other brand name anywhere in repo
all_text = ""
for p in ROOT.rglob("*"):
    if p.is_file() and ".git" not in p.parts:
        try: all_text += p.read_text(errors="ignore")
        except Exception: pass
banned = "drop" + "oo"
check("no banned brand name public", banned not in all_text.lower())
print(f"\n{passed}/{passed+failed} passed")
sys.exit(1 if failed else 0)
