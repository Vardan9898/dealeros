// DealerOS API Client
const API = {
  base: '/api',

  async get(url) {
    const r = await fetch(this.base + url);
    if (!r.ok) throw new Error(`GET ${url} failed: ${r.status}`);
    return r.json();
  },

  async post(url, data) {
    const r = await fetch(this.base + url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data)
    });
    if (!r.ok) {
      const err = await r.json().catch(() => ({}));
      throw new Error(err.message || `POST ${url} failed: ${r.status}`);
    }
    return r.json();
  },

  async put(url, data) {
    const r = await fetch(this.base + url, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data)
    });
    if (!r.ok) throw new Error(`PUT ${url} failed: ${r.status}`);
    return r.json();
  },

  async del(url) {
    const r = await fetch(this.base + url, {
      method: 'DELETE',
      headers: { 'Accept': 'application/json' }
    });
    if (!r.ok) throw new Error(`DELETE ${url} failed: ${r.status}`);
    return r.json();
  },

  async upload(url, formData) {
    const r = await fetch(this.base + url, {
      method: 'POST',
      headers: { 'Accept': 'application/json' },
      body: formData
    });
    if (!r.ok) throw new Error(`UPLOAD ${url} failed: ${r.status}`);
    return r.json();
  }
};
