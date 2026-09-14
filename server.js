const express = require("express");
const crypto = require("crypto");
const path = require("path");

const app = express();
const PORT = process.env.PORT || 3000;

// Change this in Render Environment Variables
const ADMIN_TOKEN = process.env.ADMIN_TOKEN || "change-this-admin-token";

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// Serve frontend
app.use(express.static(path.join(__dirname, "public")));

// In-memory license storage
const licenses = new Map();


// Generate secure license key
function generateKey() {
  const random = crypto.randomBytes(12).toString("hex").toUpperCase();

  return `LIC-${random.slice(0, 4)}-${random.slice(4, 8)}-${random.slice(8, 12)}-${random.slice(12, 16)}-${random.slice(16, 24)}`;
}


// Check admin authorization
function isAdmin(req) {
  const token = req.headers["x-admin-token"];
  return token && token === ADMIN_TOKEN;
}


// Admin: Generate license
app.post("/api/licenses", (req, res) => {
  if (!isAdmin(req)) {
    return res.status(401).json({
      success: false,
      message: "Unauthorized"
    });
  }

  const days = Number(req.body.days || 30);

  if (!Number.isInteger(days) || days < 1 || days > 3650) {
    return res.status(400).json({
      success: false,
      message: "Invalid expiry days"
    });
  }

  const key = generateKey();

  const license = {
    key,
    createdAt: new Date().toISOString(),
    expiresAt: new Date(
      Date.now() + days * 24 * 60 * 60 * 1000
    ).toISOString(),
    revoked: false
  };

  licenses.set(key, license);

  res.json({
    success: true,
    license
  });
});


// Admin: Get all licenses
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


// Admin: Delete/revoke license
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
    message: "License deleted"
  });
});


// Client: Verify license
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


// Health check
app.get("/api/status", (req, res) => {
  res.json({
    online: true,
    service: "License Panel"
  });
});


// Frontend
app.get("*", (req, res) => {
  res.sendFile(path.join(__dirname, "public", "index.html"));
});


app.listen(PORT, () => {
  console.log(`License Panel running on port ${PORT}`);
});
