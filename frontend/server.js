const http = require("node:http");
const next = require("next");

const dev = process.env.NODE_ENV !== "production";
const hostname = process.env.HOSTNAME || "0.0.0.0";
const port = Number.parseInt(process.env.PORT || "3000", 10);

const app = next({ dev, hostname, port });
const handle = app.getRequestHandler();

app
  .prepare()
  .then(() => {
    const server = http.createServer((req, res) => handle(req, res));

    server.on("error", (error) => {
      console.error("SIMUTU Next.js server error:", error);
      process.exit(1);
    });

    server.listen(port, hostname, () => {
      console.log(`SIMUTU frontend is listening on http://${hostname}:${port}`);
    });
  })
  .catch((error) => {
    console.error("Unable to start SIMUTU frontend:", error);
    process.exit(1);
  });
