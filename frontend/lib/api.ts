const API_URL = process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api/v1";

export function getToken() {
  if (typeof window === "undefined") return null;
  return localStorage.getItem("simutu_token");
}

export async function api<T>(path: string, options: RequestInit = {}): Promise<T> {
  const token = getToken();
  const headers = new Headers(options.headers);
  headers.set("Accept", "application/json");
  if (!(typeof FormData !== "undefined" && options.body instanceof FormData)) {
    headers.set("Content-Type", "application/json");
  }
  if (token) headers.set("Authorization", `Bearer ${token}`);

  const response = await fetch(`${API_URL}${path}`, {
    ...options,
    headers,
    cache: "no-store",
  });

  if (!response.ok) {
    const payload = await response.json().catch(() => ({}));
    const details: string[] = [];

    if (Array.isArray(payload.errors)) {
      for (const item of payload.errors) {
        if (item && typeof item === "object" && "baris" in item) {
          const messages = Array.isArray(item.kesalahan) ? item.kesalahan.join("; ") : String(item.kesalahan ?? "");
          details.push(`Baris ${item.baris}: ${messages}`);
        } else {
          details.push(typeof item === "string" ? item : JSON.stringify(item));
        }
      }
    } else if (payload.errors && typeof payload.errors === "object") {
      for (const [field, messages] of Object.entries(payload.errors)) {
        const list = Array.isArray(messages) ? messages : [messages];
        for (const message of list) details.push(`${field}: ${String(message)}`);
      }
    }

    const message = payload.message || `Permintaan gagal (${response.status})`;
    throw new Error([message, ...details].join("\\n"));
  }
  return response.json() as Promise<T>;
}

export async function downloadFile(path: string, filename: string): Promise<void> {
  const token = getToken();
  const response = await fetch(`${API_URL}${path}`, {
    headers: {
      Accept: "application/octet-stream",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    cache: "no-store",
  });

  if (!response.ok) {
    const payload = await response.json().catch(() => ({}));
    throw new Error(payload.message || `Unduhan gagal (${response.status})`);
  }

  const blob = await response.blob();
  const objectUrl = window.URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = objectUrl;
  anchor.download = filename;
  document.body.appendChild(anchor);
  anchor.click();
  anchor.remove();
  window.URL.revokeObjectURL(objectUrl);
}

export async function previewFile(path: string): Promise<void> {
  // Buka tab secara langsung saat pengguna mengklik tombol.
  const previewWindow = window.open("about:blank", "_blank");

  if (!previewWindow) {
    throw new Error("Tab pratinjau diblokir browser. Izinkan pop-up untuk SIMUTU.");
  }

  try {
    const token = getToken();
    const response = await fetch(`${API_URL}${path}`, {
      headers: {
        Accept: "application/pdf,image/*",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      cache: "no-store",
    });

    if (!response.ok) {
      const payload = await response.json().catch(() => ({}));
      throw new Error(payload.message || `Pratinjau gagal (${response.status})`);
    }

    const blob = await response.blob();
    const objectUrl = window.URL.createObjectURL(blob);

    previewWindow.location.href = objectUrl;

    // Beri waktu browser membaca dokumen sebelum URL sementara dilepas.
    window.setTimeout(() => window.URL.revokeObjectURL(objectUrl), 60000);
  } catch (error) {
    previewWindow.close();
    throw error;
  }
}
