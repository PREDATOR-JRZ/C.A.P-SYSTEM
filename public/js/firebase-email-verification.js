import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js';
import {
    getAuth,
    onAuthStateChanged,
    reload,
    sendEmailVerification,
} from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-auth.js';

const form = document.querySelector('[data-firebase-email-verification]');
const message = document.querySelector('[data-verification-message]');
const resendButton = document.querySelector('[data-verification-resend]');
const configElement = document.getElementById('firebase-config');

if (form && message && resendButton && configElement) {
    const config = JSON.parse(configElement.textContent);
    const requiredConfig = ['apiKey', 'authDomain', 'projectId', 'appId'];
    const missingConfig = requiredConfig.filter((key) => !config[key]);

    if (missingConfig.length) {
        message.textContent = `Firebase is not configured. Set: ${missingConfig.map((key) => `FIREBASE_${key.replace(/[A-Z]/g, (letter) => `_${letter}`).toUpperCase()}`).join(', ')}.`;
    } else {
        const auth = getAuth(initializeApp(config));
        const csrfToken = form.elements.namedItem('_token').value;
        let currentUser = null;
        let checking = false;
        let verificationComplete = false;

        const setMessage = (text, isError = false) => {
            message.textContent = text;
            message.classList.toggle('err', isError);
            message.classList.toggle('muted', !isError);
        };

        const verificationUrlFor = (email) => {
            const url = new URL(form.dataset.verificationUrl, window.location.origin);
            url.searchParams.set('email', email);
            return url.toString();
        };

        const continueToDashboard = async (user) => {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ id_token: await user.getIdToken(true) }),
            });
            const result = await response.json().catch(() => ({}));

            if (!response.ok || typeof result.redirect !== 'string') {
                throw new Error(result.message || 'Your email is verified, but the account could not be signed in. Please log in to continue.');
            }

            window.location.assign(result.redirect);
        };

        const checkVerification = async (user) => {
            if (!user || checking || verificationComplete) return;

            checking = true;

            try {
                await reload(user);

                if (!user.emailVerified) {
                    resendButton.disabled = false;
                    setMessage(`Waiting for verification of ${user.email}. This page will redirect after you verify.`);
                    return;
                }

                verificationComplete = true;
                resendButton.disabled = true;
                setMessage('Email verified. Redirecting to your dashboard.');
                await continueToDashboard(user);
            } catch (error) {
                setMessage(error.message || 'Could not confirm your email verification. Please try again or log in.', true);
                resendButton.disabled = user.emailVerified;
            } finally {
                checking = false;
            }
        };

        onAuthStateChanged(auth, (user) => {
            currentUser = user;

            if (user) {
                checkVerification(user);
            } else {
                resendButton.disabled = true;
                setMessage('This browser is not signed in to the new account. Verify your email, then log in to continue.', true);
            }
        });

        window.setInterval(() => {
            if (currentUser) checkVerification(currentUser);
        }, 5000);

        resendButton.addEventListener('click', async () => {
            if (!currentUser) {
                setMessage('Sign in to your account before requesting another verification email.', true);
                return;
            }

            resendButton.disabled = true;

            try {
                await sendEmailVerification(currentUser, {
                    url: verificationUrlFor(currentUser.email),
                });
                setMessage(`A new verification link was sent to ${currentUser.email}.`);
            } catch (error) {
                setMessage(`Could not resend the verification email (${error.code || 'unknown error'}). Please try again later.`, true);
            } finally {
                resendButton.disabled = currentUser.emailVerified;
            }
        });
    }
}
