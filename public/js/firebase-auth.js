import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js';
import {
    createUserWithEmailAndPassword,
    getAuth,
    sendEmailVerification,
    sendPasswordResetEmail,
    signInWithEmailAndPassword,
    signOut,
} from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-auth.js';

const form = document.querySelector('[data-firebase-auth]');
const message = document.querySelector('[data-auth-message]');
const resetButton = document.getElementById('firebase-forgot-password');
const configElement = document.getElementById('firebase-config');

if (form && message && configElement) {
    const config = JSON.parse(configElement.textContent);
    const requiredConfig = ['apiKey', 'authDomain', 'projectId', 'appId'];
    const missingConfig = requiredConfig.filter((key) => !config[key]);

    if (missingConfig.length) {
        message.textContent = `Firebase is not configured. Set: ${missingConfig.map((key) => `FIREBASE_${key.replace(/[A-Z]/g, (letter) => `_${letter}`).toUpperCase()}`).join(', ')}.`;
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        if (resetButton) resetButton.disabled = true;
    } else {
        const auth = getAuth(initializeApp(config));
        const csrfToken = form.elements.namedItem('_token').value;
        const setMessage = (text) => {
            message.textContent = text;
        };
        const resetEmailSentMessage = 'If an account exists for that email, a password reset email has been sent.';
        const verificationUrlFor = (email) => {
            if (!form.dataset.verificationUrl) {
                throw new Error('The email verification screen is not configured.');
            }

            const url = new URL(form.dataset.verificationUrl, window.location.origin);
            url.searchParams.set('email', email);
            return url;
        };

        const firebaseErrorMessage = (error) => {
            switch (error.code) {
                case 'auth/invalid-login-credentials':
                case 'auth/invalid-credential':
                case 'auth/wrong-password':
                case 'auth/user-not-found':
                    return 'The email or password is incorrect.';
                case 'auth/invalid-email':
                    return 'Enter a valid email address.';
                case 'auth/email-already-in-use':
                    return 'A Firebase account already uses this email. Sign in instead.';
                case 'auth/weak-password':
                    return 'Choose a password with at least 8 characters.';
                case 'auth/operation-not-allowed':
                    return 'Email/password sign-in is disabled in Firebase. Enable it in Firebase Console.';
                case 'auth/configuration-not-found':
                    return "Firebase Authentication is not configured for this project. Set it up in Firebase Console, enable the Email/Password provider, and confirm this app uses that project's web configuration.";
                case 'auth/unauthorized-domain':
                    return 'This site is not authorized for Firebase sign-in. Add its domain in Firebase Console under Authentication settings.';
                case 'auth/network-request-failed':
                    return 'Could not reach Firebase. Check your internet connection, browser extensions, and network restrictions.';
                case 'auth/too-many-requests':
                    return 'Too many sign-in attempts. Wait a little before trying again.';
                case 'auth/user-disabled':
                    return 'This Firebase account is disabled. Contact an administrator.';
                case 'auth/invalid-api-key':
                    return 'The Firebase web API key is invalid. Check the Firebase configuration.';
                default:
                    return `Firebase sign-in failed (${error.code || 'unknown error'}). Check your connection and Firebase configuration, then try again.`;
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

        if (resetButton) {
            resetButton.addEventListener('click', async () => {
                setMessage('');

                const emailInput = form.elements.namedItem('email');
                emailInput.value = emailInput.value.trim();

                if (!emailInput.checkValidity()) {
                    emailInput.reportValidity();
                    return;
                }

                resetButton.disabled = true;

                try {
                    await sendPasswordResetEmail(auth, emailInput.value);
                    setMessage(resetEmailSentMessage);
                } catch (error) {
                    if (error.code === 'auth/user-not-found') {
                        setMessage(resetEmailSentMessage);
                    } else if (error.code === 'auth/invalid-email') {
                        setMessage('Enter a valid email address.');
                    } else if (error.code === 'auth/too-many-requests') {
                        setMessage('Too many reset requests. Please wait before trying again.');
                    } else {
                        setMessage('Could not send the password reset email. Check your connection and Firebase configuration, then try again.');
                    }
                } finally {
                    resetButton.disabled = false;
                }
            });
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            setMessage('');

            const submitButton = form.querySelector('button[type="submit"]');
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

                    if (credential.user.emailVerified) {
                        await signOut(auth);
                        window.location.assign(result.redirect);
                        return;
                    }

                    try {
                        await sendEmailVerification(credential.user, {
                            url: verificationUrlFor(email).toString(),
                        });
                    } catch {
                        setMessage('Account created, but Firebase could not send the verification email. Go to login and try again to resend it.');
                        return;
                    }

                    window.location.assign(result.redirect);
                    return;
                }

                const credential = await signInWithEmailAndPassword(auth, email, password);

                if (!credential.user.emailVerified) {
                    const verificationUrl = verificationUrlFor(email);
                    await sendEmailVerification(credential.user, { url: verificationUrl.toString() });
                    window.location.assign(verificationUrl.toString());
                    return;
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

    }
}
