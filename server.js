const express = require("express");

const app = express();
const PORT = process.env.PORT || 3000;

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

app.get("/", (req, res) => {
  res.send(`
    <!DOCTYPE html>
    <html>
      <head>
        <title>BGMI Loader Panel</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
      </head>
      <body>
        <h1>BGMI Loader Panel</h1>
        <p>Panel is running successfully.</p>
      </body>
    </html>
  `);
});

app.listen(PORT, () => {
  console.log(`Panel running on port ${PORT}`);
});
