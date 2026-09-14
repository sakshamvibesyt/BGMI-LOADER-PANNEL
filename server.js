const express = require("express");
const path = require("path");

const app = express();
const PORT = process.env.PORT || 3000;

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// Serve panel files
app.use(express.static(path.join(__dirname, "public")));

// Main panel
app.get("/", (req, res) => {
  res.sendFile(path.join(__dirname, "public", "index.html"));
});

// Health check
app.get("/api/status", (req, res) => {
  res.json({
    status: "online",
    message: "BGMI Loader Panel is running"
  });
});

app.listen(PORT, () => {
  console.log(`BGMI Loader Panel running on port ${PORT}`);
});
