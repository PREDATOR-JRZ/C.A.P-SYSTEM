import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js';
import {
    createUserWithEmailAndPassword,
    getAuth,
    sendEmailVerification,
    signInWithEmailAndPassword,
    signOut,
} from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-auth.js';

const form = document.querySelector('[data-firebase-auth]');
const message = document.querySelector('[data-auth-message]');
const setupButton = document.getElementById('firebase-link-account');
const configElement = document.getElementById('firebase-config');

if (form && message && configElement) {
    const config = JSON.parse(configElement.textContent);
    const requiredConfig = ['apiKey', 'authDomain', 'projectId', 'appId'];
    const missingConfig = requiredConfig.filter((key) => !config[key]);

    if (missingConfig.length) {
        message.textContent = `Firebase is not configured. Set: ${missingConfig.map((key) => `FIREBASE_${key.replace(/[A-Z]/g, (letter) => `_${letter}`).toUpperCase()}`).join(', ')}.`;
        const submitButton = form.querySelector('[data-auth-step-submit]');
        if (submitButton) submitButton.disabled = true;
        if (setupButton) setupButton.disabled = true;
    } else {
        const auth = getAuth(initializeApp(config));
        const csrfToken = form.elements.namedItem('_token').value;
        const setMessage = (text) => {
            message.textContent = text;
        };

        const firebaseErrorMessage = (error) => {
            switch (error.code) {
                case 'auth/invalid-credential':
                case 'auth/wrong-password':
                case 'auth/user-not-found':
                    return 'The email or password is incorrect.';
                case 'auth/email-already-in-use':
                    return 'A Firebase account already uses this email. Sign in instead.';
                case 'auth/weak-password':
                    return 'Choose a password with at least 8 characters.';
                case 'auth/operation-not-allowed':
                    return 'Email/password sign-in is disabled in Firebase. Enable it in Firebase Console.';
                case 'auth/invalid-api-key':
                    return 'The Firebase web API key is invalid. Check the Firebase configuration.';
                default:
                    return 'Firebase sign-in failed. Check your connection and Firebase configuration, then try again.';
            }
        };

        const postRegistration = async (idToken) => {
            const data = new FormData(form);
            data.delete('password');
            data.delete('password_confirmation');
            data.set('firebase_id_token', idToken);

            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: data,
            });
            const result = await response.json();

            if (!response.ok) {
                const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : null;
                throw new Error(validationMessage || result.message || 'The account could not be registered.');
            }

            return result;
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            setMessage('');

            const submitButton = form.querySelector('button[type="submit"], button:not([type])');
            if (submitButton) submitButton.disabled = true;

            try {
                const email = form.elements.namedItem('email').value.trim();
                const password = form.elements.namedItem('password').value;

                if (form.dataset.firebaseAuth === 'register') {
                    if (password !== form.elements.namedItem('password_confirmation').value) {
                        throw new Error('The password confirmation does not match.');
                    }

                    const credential = await createUserWithEmailAndPassword(auth, email, password);
                    const result = await postRegistration(await credential.user.getIdToken());

                    try {
                        await sendEmailVerification(credential.user);
                    } catch {
                        await signOut(auth);
                        setMessage('Account created, but Firebase could not send the verification email. Go to login and try again to resend it.');
                        return;
                    }

                    await signOut(auth);
                    window.location.assign(result.redirect);
                    return;
                }

                const credential = await signInWithEmailAndPassword(auth, email, password);

                if (!credential.user.emailVerified) {
                    await sendEmailVerification(credential.user);
                    await signOut(auth);
                    throw new Error('Verify your email using the link Firebase sent, then log in again. We sent a new verification email.');
                }

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ id_token: await credential.user.getIdToken() }),
                });
                const result = await response.json();

                if (!response.ok) {
                    await signOut(auth);
                    throw new Error(result.message || 'The account could not be signed in.');
                }

                window.location.assign(result.redirect);
            } catch (error) {
                setMessage(error.code ? firebaseErrorMessage(error) : error.message);
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        });

        if (setupButton) {
            setupButton.addEventListener('click', async () => {
                setMessage('');
                setupButton.disabled = true;

                try {
                    const email = form.elements.namedItem('email').value.trim();
                    const password = form.elements.namedItem('password').value;

                    if (!email || password.length < 8) {
                        throw new Error('Enter your account email and a password with at least 8 characters.');
                    }

                    const credential = await createUserWithEmailAndPassword(auth, email, password);
                    await sendEmailVerification(credential.user);
                    await signOut(auth);
                    setMessage('Firebase sign-in created. Verify your email, then log in to link it to your CICS account.');
                } catch (error) {
                    setMessage(error.code ? firebaseErrorMessage(error) : error.message);
                } finally {
                    setupButton.disabled = false;
                }
            });
        }
    }
}
