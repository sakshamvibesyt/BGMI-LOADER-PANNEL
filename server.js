const express = require("express");
const crypto = require("crypto");
const path = require("path");

const app = express();
const PORT = process.env.PORT || 3000;

const ADMIN_TOKEN = process.env.ADMIN_TOKEN;

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

app.use(express.static(path.join(__dirname, "public")));

const licenses = new Map();

function generateKey() {
  const random = crypto.randomBytes(12).toString("hex").toUpperCase();

  return `LIC-${random.slice(0, 4)}-${random.slice(4, 8)}-${random.slice(8, 12)}-${random.slice(12, 16)}-${random.slice(16, 24)}`;
}

function isAdmin(req) {
  const token = req.headers["x-admin-token"];

  return Boolean(
    ADMIN_TOKEN &&
    token &&
    token === ADMIN_TOKEN
  );
}


/* =========================
   ADMIN LOGIN CHECK
========================= */

app.get("/api/admin/verify", (req, res) => {

  if (!isAdmin(req)) {
    return res.status(401).json({
      success: false,
      authenticated: false,
      message: "Invalid admin token"
    });
  }

  res.json({
    success: true,
    authenticated: true,
    message: "Authentication successful"
  });

});


/* =========================
   GENERATE LICENSE
========================= */

app.post("/api/licenses", (req, res) => {

  if (!isAdmin(req)) {
    return res.status(401).json({
      success: false,
      message: "Unauthorized"
    });
  }

  const days = Number(req.body.days || 30);

  if (
    !Number.isInteger(days) ||
    days < 1 ||
    days > 3650
  ) {
    return res.status(400).json({
      success: false,
      message: "Invalid expiry days"
    });
  }

  const key = generateKey();

  const license = {
    key: key,
    createdAt: new Date().toISOString(),
    expiresAt: new Date(
      Date.now() + days * 24 * 60 * 60 * 1000
    ).toISOString(),
    revoked: false
  };

  licenses.set(key, license);

  res.json({
    success: true,
    license: license
  });

});


/* =========================
   GET LICENSES
========================= */

app.get("/api/licenses", (req, res) => {

  if (!isAdmin(req)) {
    return res.status(401).json({
      success: false,
      message: "Unauthorized"
    });
  }

  res.json({
    success: true,
    licenses: Array.from(licenses.values())
  });

});


/* =========================
   DELETE LICENSE
========================= */

app.delete("/api/licenses/:key", (req, res) => {

  if (!isAdmin(req)) {
    return res.status(401).json({
      success: false,
      message: "Unauthorized"
    });
  }

  const key = req.params.key;

  if (!licenses.has(key)) {
    return res.status(404).json({
      success: false,
      message: "License not found"
    });
  }

  licenses.delete(key);

  res.json({
    success: true,
    message: "License revoked successfully"
  });

});


/* =========================
   CLIENT LICENSE VERIFY
========================= */

app.post("/api/license/verify", (req, res) => {

  const key = String(req.body.key || "").trim();

  if (!key) {
    return res.status(400).json({
      success: false,
      valid: false,
      message: "License key required"
    });
  }

  const license = licenses.get(key);

  if (!license) {
    return res.json({
      success: true,
      valid: false,
      message: "Invalid license key"
    });
  }

  if (license.revoked) {
    return res.json({
      success: true,
      valid: false,
      message: "License revoked"
    });
  }

  if (new Date(license.expiresAt) <= new Date()) {
    return res.json({
      success: true,
      valid: false,
      message: "License expired"
    });
  }

  res.json({
    success: true,
    valid: true,
    message: "License valid",
    expiresAt: license.expiresAt
  });

});


/* =========================
   SERVER STATUS
========================= */

app.get("/api/status", (req, res) => {

  res.json({
    online: true,
    service: "Cyber License Panel"
  });

});


/* =========================
   FRONTEND
========================= */

app.get("*", (req, res) => {

  res.sendFile(
    path.join(__dirname, "public", "index.html")
  );

});


app.listen(PORT, () => {

  console.log(
    `Cyber License Panel running on port ${PORT}`
  );

});
