# Sample Request/Response — Shipper API V3 UAT

> Data diambil langsung dari Sandbox (26 Jun 2026)

---

## 1a. Get Pricing Domestic — Regular

### Request
```json
POST /v3/pricing/domestic/regular
{
  "origin": { "area_id": 4828 },
  "destination": { "area_id": 4840 },
  "weight": 0.5,
  "height": 10,
  "length": 10,
  "width": 10,
  "item_value": 1200000,
  "cod": false,
  "for_order": true,
  "use_insurance": true,
  "sort_by": ["final_price"],
  "limit": 3
}
```

### Response (status 200)
```json
{
  "metadata": {
    "path": "/v3/pricing/domestic",
    "http_status_code": 200,
    "http_status": "OK",
    "timestamp": 1623820620
  },
  "data": {
    "origin": {
      "area_id": 4828,
      "area_name": "Karet Kuningan",
      "suburb_id": 482,
      "suburb_name": "Setia Budi",
      "city_id": 41,
      "city_name": "Jakarta Selatan",
      "province_id": 6,
      "province_name": "DKI Jakarta",
      "country_id": 228,
      "country_name": "INDONESIA"
    },
    "destination": {
      "area_id": 4840,
      "area_name": "Gunung Sahari Selatan",
      "suburb_id": 501,
      "suburb_name": "Kemayoran",
      "city_id": 43,
      "city_name": "Jakarta Pusat",
      "province_id": 6,
      "province_name": "DKI Jakarta",
      "country_id": 228,
      "country_name": "INDONESIA"
    },
    "pricings": [
      {
        "logistic": {
          "id": 5,
          "name": "SiCepat",
          "logo_url": "https://global-cdn.shipper.id/images/png/logistic/sicepat.240x90.png",
          "code": "SCP",
          "company_name": "PT SiCepat Ekspres Indonesia"
        },
        "rate": {
          "id": 58,
          "name": "REG",
          "type": "Regular",
          "description": "Regular"
        },
        "weight": 0.5,
        "volume": 1000,
        "volume_weight": 0.167,
        "final_weight": 1,
        "min_day": 1,
        "max_day": 2,
        "unit_price": 10000,
        "total_price": 10000,
        "discount": 0,
        "discount_value": 0,
        "discounted_price": 10000,
        "insurance_fee": 3000,
        "must_use_insurance": true,
        "liability_value": 1200000,
        "final_price": 11000,
        "currency": "IDR",
        "insurance_applied": true
      }
    ]
  }
}
```

---

## 1b. Get Pricing Domestic — Instant/Same Day (dengan Koordinat)

Request menggunakan area_id yang sama untuk origin & destination (self-route, dalam kota).
Parameter tetap: weight, item_value, `use_insurance: false` saat discovery.

---

## 2. Create Order

### Request
```json
POST /v3/order
{
  "coverage": "domestic",
  "payment_type": "postpay",
  "external_id": "ORDER-XXXXX",
  "consigner": {
    "name": "Nama Toko",
    "phone_number": "62812xxxxxx"
  },
  "consignee": {
    "name": "Nama Pembeli",
    "phone_number": "62812xxxxxx"
  },
  "origin": {
    "address": "Alamat Toko",
    "area_id": 4828
  },
  "destination": {
    "address": "Alamat Pembeli",
    "area_id": 4840
  },
  "package": {
    "weight": 0.5,
    "height": 10,
    "length": 10,
    "width": 10,
    "package_type": 2,
    "price": 1200000,
    "items": [
      { "name": "Produk A", "price": 1200000, "qty": 1 }
    ]
  },
  "courier": {
    "rate_id": 58,
    "cod": false,
    "use_insurance": true
  }
}
```

### Response
```json
{
  "metadata": { "http_status_code": 200, "http_status": "OK" },
  "data": {
    "order_id": "shipper-uuid-order-id",
    "awb_number": "SHP1234567890",
    "status": "pending"
  }
}
```

---

## 3. Pickup Request

### Request (Tanpa Timeslot)
```json
POST /v3/pickup
{
  "data": {
    "order_activation": {
      "order_id": ["shipper-uuid-order-id"],
      "pickup_time": "2026-06-26T18:00:00+07:00"
    }
  }
}
```

### Request (Dengan Timeslot)
```json
POST /v3/pickup/timeslot
{
  "data": {
    "order_activation": {
      "order_id": ["shipper-uuid-order-id"],
      "timezone": "Asia/Jakarta",
      "start_time": "09:00",
      "end_time": "12:00"
    }
  }
}
```

### Response
```json
{
  "data": {
    "order_activations": [
      {
        "order_id": "shipper-uuid-order-id",
        "pickup_code": "PCK20260626XXX",
        "pickup_time": "2026-06-26T18:00:00+07:00",
        "is_activate": true
      }
    ]
  }
}
```

---

## 5. Get Shipping Label

### Request
```json
POST /v3/order/label
{
  "id": ["shipper-uuid-order-id"],
  "type": "LBL"
}
```

### Response
```json
{
  "data": {
    "url": "https://shipper.id/label/xxxxx/pdf"
  }
}
```
