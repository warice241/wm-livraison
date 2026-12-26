(function () {
  const baseElement = document.querySelector('base');
  const appBase = new URL(baseElement ? baseElement.href : './', window.location.href);
  let csrfToken = null;

  class ApiError extends Error {
    constructor(message, status, fields) {
      super(message);
      this.name = 'ApiError';
      this.status = status;
      this.fields = fields || {};
    }
  }

  async function request(path, options) {
    const settings = options || {};
    const method = settings.method || 'GET';
    const headers = new Headers({ Accept: 'application/json' });
    const changesData = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);

    if (settings.body !== undefined) {
      headers.set('Content-Type', 'application/json');
    }

    if (changesData) {
      if (!csrfToken) {
        await getCsrfToken();
      }
      headers.set('X-CSRF-Token', csrfToken);
    }

    let response;
    try {
      response = await fetch(new URL(`api/${path}`, appBase), {
        method: method,
        credentials: 'same-origin',
        headers: headers,
        body: settings.body === undefined ? undefined : JSON.stringify(settings.body)
      });
    } catch {
      throw new ApiError('Le serveur est momentanément inaccessible.', 0);
    }

    const responseText = await response.text();
    let payload;
    try {
      payload = JSON.parse(responseText);
    } catch {
      throw new ApiError('Le serveur a renvoyé une réponse invalide.', response.status);
    }

    if (!response.ok) {
      throw new ApiError(
        payload.message || 'La requête a échoué.',
        response.status,
        payload.fields
      );
    }

    if (typeof payload.csrf_token === 'string') {
      csrfToken = payload.csrf_token;
    }

    return payload;
  }

  async function getCsrfToken() {
    const result = await request('csrf');
    csrfToken = result.csrf_token;
    return csrfToken;
  }

  window.WMApi = {
    get: function (path) {
      return request(path);
    },
    post: function (path, body) {
      return request(path, { method: 'POST', body: body });
    },
    put: function (path, body) {
      return request(path, { method: 'PUT', body: body });
    },
    patch: function (path, body) {
      return request(path, { method: 'PATCH', body: body });
    },
    delete: function (path) {
      return request(path, { method: 'DELETE' });
    },
    getCsrfToken: getCsrfToken,
    ApiError: ApiError
  };
}());
