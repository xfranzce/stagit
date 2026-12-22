// Admin passkeys (WebAuthn): sign in on the login page, add one under "My security".

const toBytes = (text) => Uint8Array.from(atob(text.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
const toText = (buffer) => btoa(String.fromCharCode(...new Uint8Array(buffer))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

async function post(url, token, body = {}) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message = Object.values(data.errors ?? {})[0]?.[0] ?? data.message;
        throw new Error(response.status === 419 ? 'The page expired. Reload it and try again.' : message || 'Something went wrong.');
    }
    return data;
}

async function signIn(root, token) {
    const { publicKey } = await post(root.dataset.optionsUrl, token);
    publicKey.challenge = toBytes(publicKey.challenge);
    const credential = await navigator.credentials.get({ publicKey });
    const { redirect } = await post(root.dataset.loginUrl, token, {
        id: toText(credential.rawId),
        clientDataJSON: toText(credential.response.clientDataJSON),
        authenticatorData: toText(credential.response.authenticatorData),
        signature: toText(credential.response.signature),
    });
    window.location.assign(redirect);
}

async function add(form, token) {
    const { publicKey } = await post(form.dataset.optionsUrl, token, { current_password: form.elements.current_password.value });
    publicKey.challenge = toBytes(publicKey.challenge);
    publicKey.user.id = toBytes(publicKey.user.id);
    publicKey.excludeCredentials = publicKey.excludeCredentials.map((c) => ({ ...c, id: toBytes(c.id) }));
    const credential = await navigator.credentials.create({ publicKey });
    const { redirect } = await post(form.dataset.storeUrl, token, {
        name: form.elements.name.value,
        clientDataJSON: toText(credential.response.clientDataJSON),
        attestationObject: toText(credential.response.attestationObject),
    });
    window.location.assign(redirect);
}

function bind(element, event, button, action) {
    const error = document.querySelector('[data-passkey-error]');
    element.addEventListener(event, async (e) => {
        e.preventDefault();
        error.hidden = true;
        button.disabled = true;
        try {
            if (!window.PublicKeyCredential) throw new Error('This browser does not support passkeys, or the page is not on HTTPS.');
            await action();
        } catch (problem) {
            // NotAllowedError = the person closed the browser's passkey window.
            error.textContent = problem.name === 'NotAllowedError' ? 'The passkey request was cancelled.' : problem.message;
            error.hidden = false;
        }
        button.disabled = false;
    });
}

const login = document.querySelector('[data-passkey-login]');
if (login) {
    const button = login.querySelector('button');
    const token = document.querySelector('input[name="_token"]').value;
    bind(button, 'click', button, () => signIn(login, token));
}

const form = document.querySelector('[data-passkey-add]');
if (form) {
    bind(form, 'submit', form.querySelector('button'), () => add(form, form.elements._token.value));
}
