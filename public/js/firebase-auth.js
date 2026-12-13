import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js';
import {
    createUserWithEmailAndPassword,
    GoogleAuthProvider,
    getAuth,
    sendEmailVerification,
    sendPasswordResetEmail,
    signInWithEmailAndPassword,
    signInWithPopup,
    signOut,
    updateProfile,
} from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-auth.js';

const config = JSON.parse(document.querySelector('#firebase-config').textContent);
const message = document.querySelector('#auth-message');
const loginForm = document.querySelector('#email-login-form');
const registerForm = document.querySelector('#register-form');
const loginButton = document.querySelector('#email-login');
const hasFirebaseConfig = Boolean(config.apiKey && config.projectId);
const auth = hasFirebaseConfig ? getAuth(initializeApp(config)) : null;

if (! hasFirebaseConfig) {
    message.textContent = 'Konfigurasi Firebase belum lengkap. Isi FIREBASE_API_KEY di file .env lalu muat ulang aplikasi.';
    message.hidden = false;
    message.classList.add('is-error');
    document.querySelectorAll('.login-card button').forEach((button) => {
        button.disabled = true;
    });
}

class LaravelSessionError extends Error {}

function showMessage(text, isError = false) {
    message.textContent = text;
    message.hidden = false;
    message.classList.toggle('is-error', isError);
}

function firebaseMessage(error) {
    const messages = {
        'auth/account-exists-with-different-credential': 'Email ini sudah memakai metode login lain. Coba masuk dengan metode yang sebelumnya digunakan.',
        'auth/api-key-not-valid': 'API key Firebase tidak valid. Periksa FIREBASE_API_KEY di .env.',
        'auth/cancelled-popup-request': 'Permintaan login Google dibatalkan karena ada jendela login lain yang sedang dibuka.',
        'auth/email-already-in-use': 'Email ini sudah digunakan. Silakan masuk.',
        'auth/invalid-credential': 'Email atau password tidak sesuai.',
        'auth/invalid-email': 'Format email belum benar.',
        'auth/operation-not-allowed': 'Metode login ini belum diaktifkan. Aktifkan Google dan Email/Password di Firebase Console → Authentication → Sign-in method.',
        'auth/popup-closed-by-user': 'Jendela login Google ditutup sebelum selesai.',
        'auth/popup-blocked': 'Popup login Google diblokir browser. Izinkan popup untuk localhost lalu coba lagi.',
        'auth/too-many-requests': 'Terlalu banyak percobaan. Coba lagi beberapa saat.',
        'auth/unauthorized-domain': 'Domain aplikasi belum diizinkan Firebase. Tambahkan localhost di Firebase Console → Authentication → Settings → Authorized domains.',
        'auth/weak-password': 'Gunakan password minimal 6 karakter.',
        'auth/network-request-failed': 'Koneksi internet bermasalah. Coba lagi.',
    };

    return messages[error.code] ?? `Login tidak berhasil${error.code ? ` (${error.code})` : ''}. ${error.message ?? 'Periksa konfigurasi Firebase dan coba lagi.'}`;
}

// PSAJ-AUTH: kirim Firebase ID token ke Laravel untuk dibuatkan session aplikasi.
async function postLaravelSession(idToken) {
    return fetch('/auth/firebase/session', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({ id_token: idToken }),
    });
}

async function refreshCsrfToken() {
    const response = await fetch('/login', {
        headers: { Accept: 'text/html' },
        cache: 'no-store',
    });

    if (! response.ok) {
        throw new LaravelSessionError('Sesi halaman login sudah kedaluwarsa. Muat ulang halaman, lalu coba lagi.');
    }

    const html = await response.text();
    const refreshedPage = new DOMParser().parseFromString(html, 'text/html');
    const token = refreshedPage.querySelector('meta[name="csrf-token"]')?.content;

    if (! token) {
        throw new LaravelSessionError('Token keamanan tidak dapat diperbarui. Muat ulang halaman, lalu coba lagi.');
    }

    document.querySelector('meta[name="csrf-token"]').content = token;
}

async function createLaravelSession(user) {
    const idToken = await user.getIdToken(true);
    let response = await postLaravelSession(idToken);

    if (response.status === 419) {
        await refreshCsrfToken();
        response = await postLaravelSession(idToken);
    }

    const responseText = await response.text();
    let result;

    try {
        result = JSON.parse(responseText);
    } catch {
        throw new LaravelSessionError(`Server menolak sesi login (HTTP ${response.status}). Periksa log Laravel.`);
    }

    if (!response.ok) {
        if (response.status === 419) {
            throw new LaravelSessionError('Sesi keamanan masih tidak cocok. Muat ulang halaman login dan coba lagi.');
        }

        throw new LaravelSessionError(result.message ?? 'Sesi login tidak dapat dibuat.');
    }

    const loginPage = document.querySelector('.login-page');
    if (loginPage && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        loginPage.classList.add('is-leaving');
        await new Promise((resolve) => window.setTimeout(resolve, 240));
    }

    window.location.assign(result.redirect);
}

function setBusy(isBusy) {
    for (const button of document.querySelectorAll('.login-card button')) {
        button.disabled = isBusy || !hasFirebaseConfig;
    }
    if (loginButton) {
        loginButton.textContent = isBusy ? 'Memproses...' : 'Masuk';
    }
}

if (loginForm) {
    document.querySelector('#google-login').addEventListener('click', async () => {
        setBusy(true);

        try {
            const provider = new GoogleAuthProvider();
            provider.setCustomParameters({ prompt: 'select_account' });
            const result = await signInWithPopup(auth, provider);
            await createLaravelSession(result.user);
        } catch (error) {
            showMessage(error instanceof LaravelSessionError ? error.message : firebaseMessage(error), true);
        } finally {
            setBusy(false);
        }
    });

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        setBusy(true);

        try {
            const credentials = await signInWithEmailAndPassword(
                auth,
                loginForm.elements.email.value.trim(),
                loginForm.elements.password.value,
            );

            if (! credentials.user.emailVerified) {
                await signOut(auth);
                showMessage('Email belum diverifikasi. Buka tautan verifikasi yang dikirim ke emailmu.', true);
                return;
            }

            await createLaravelSession(credentials.user);
        } catch (error) {
            showMessage(error instanceof LaravelSessionError ? error.message : firebaseMessage(error), true);
        } finally {
            setBusy(false);
        }
    });

    document.querySelector('#reset-password').addEventListener('click', async () => {
        const email = loginForm.elements.email.value.trim();

        if (! email) {
            showMessage('Isi alamat email terlebih dahulu untuk mengatur ulang password.', true);
            return;
        }

        setBusy(true);

        try {
            await sendPasswordResetEmail(auth, email);
            showMessage('Jika email terdaftar, tautan pengaturan ulang password akan dikirim.');
        } catch (error) {
            showMessage(firebaseMessage(error), true);
        } finally {
            setBusy(false);
        }
    });
}

if (registerForm) {
    registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const password = registerForm.elements.password.value;
        const confirmation = registerForm.elements.password_confirmation.value;

        if (password !== confirmation) {
            showMessage('Konfirmasi password belum sama.', true);
            return;
        }

        setBusy(true);

        try {
            const credentials = await createUserWithEmailAndPassword(
                auth,
                registerForm.elements.email.value.trim(),
                password,
            );

            await updateProfile(credentials.user, {
                displayName: registerForm.elements.name.value.trim(),
            });
            await sendEmailVerification(credentials.user);
            await signOut(auth);
            showMessage('Akun berhasil dibuat. Periksa email dan klik tautan verifikasi sebelum masuk.');
            document.querySelector('#register-success-link').hidden = false;
        } catch (error) {
            showMessage(firebaseMessage(error), true);
        } finally {
            setBusy(false);
        }
    });
}
