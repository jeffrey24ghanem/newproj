// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    
    const signInBtn = document.querySelector('.sign-in-js');
    const rememberBtn = document.querySelector('.remember-me-js');
    const email = document.querySelector('.email-js');
    const pass = document.querySelector('.pass-js');
    const errorMsg = document.querySelector('.error-msg-js');
    const loginForm = document.getElementById('loginForm');

    // Prevent default form submission
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            await login();
        });
    }

    // Load saved email on page load
    const savedEmail = getCookie('remembered_email');
    if (savedEmail) {
        email.value = savedEmail;
        rememberBtn.checked = true;
    }

    // Sign in button click (backup handler)
    if (signInBtn) {
        signInBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            
            if (errorMsg) {
                errorMsg.style.display = 'none';
            }
            
            if (email.value === '' || pass.value === '') {
                showError('Please fill in all fields');
                return;
            }
            
            if (!isValidEmail(email.value)) {
                showError('Please enter a valid email address');
                return;
            }
            
            if (pass.value.length < 6) {
                showError('Password must be at least 6 characters');
                return;
            }
            
            await login();
        });
    }

    // Email enter key
    if (email) {
        email.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                pass.focus();
            }
        });
    }

    // Password enter key
    if (pass) {
        pass.addEventListener('keypress', async (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                await login();
            }
        });
    }

    // Login function
    async function login(){
        if (errorMsg) {
            errorMsg.style.display = 'none';
        }
        
        if (email.value === '' || pass.value === '') {
            showError('Please fill in all fields');
            return;
        }
        
        if (!isValidEmail(email.value)) {
            showError('Please enter a valid email address');
            return;
        }
        
        if (pass.value.length < 6) {
            showError('Password must be at least 6 characters');
            return;
        }

        signInBtn.disabled = true;
        signInBtn.textContent = 'Signing In...';

        try {
            const isRememberChecked = rememberBtn && rememberBtn.checked;
            
            const formData = new URLSearchParams();
            formData.append('email', email.value);
            formData.append('password', pass.value);
            formData.append('remember', isRememberChecked ? '1' : '0');

            const response = await fetch('login_process.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Handle remember me cookie
                if (isRememberChecked) {
                    setCookie('remembered_email', email.value, 30);
                } else {
                    deleteCookie('remembered_email');
                }

                showSuccess('Login successful! Redirecting...');

                setTimeout(() => {
                    window.location.href = data.redirect || '../customer/menu.php';
                }, 1000);
            } else {
                showError(data.message || 'Invalid email or password');
                signInBtn.disabled = false;
                signInBtn.textContent = 'Sign In';
            }

        } catch(error) {
            console.error('Error:', error);
           
            if (error.message.includes('Failed to fetch')) {
                showError('Cannot connect to server. Check your internet connection.');
            } else if (error.message.includes('JSON')) {
                showError('Server error. Please try again later.');
            } else {
                showError('An unexpected error occurred. Please try again.');
            }

            signInBtn.disabled = false;
            signInBtn.textContent = 'Sign In';
        }
    }

    function isValidEmail(emailValue) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(emailValue);
    }

    function showError(message) {
        if (errorMsg) {
            errorMsg.style.display = 'block';
            errorMsg.style.background = 'rgba(255, 0, 0, 0.2)';
            errorMsg.style.color = '#ff6b6b';
            errorMsg.textContent = message;
            
            if (email) email.style.borderColor = 'rgba(255, 0, 0, 0.5)';
            if (pass) pass.style.borderColor = 'rgba(255, 0, 0, 0.5)';
            
            setTimeout(() => {
                if (email) email.style.borderColor = '';
                if (pass) pass.style.borderColor = '';
            }, 2000);
        } else {
            alert(message);
        }
    }

    function showSuccess(message) {
        if (errorMsg) {
            errorMsg.style.display = 'block';
            errorMsg.style.background = 'rgba(0, 255, 0, 0.2)';
            errorMsg.style.color = '#51cf66';
            errorMsg.textContent = message;
        }
    }

});

// Cookie functions outside DOMContentLoaded
function setCookie(name, value, days) {
    const expires = new Date();
    expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
    document.cookie = `${name}=${encodeURIComponent(value)};expires=${expires.toUTCString()};path=/`;
}

function getCookie(name) {
    const nameEQ = name + "=";
    const ca = document.cookie.split(';');
    for(let i = 0; i < ca.length; i++) {
        let c = ca[i];
        while (c.charAt(0) === ' ') c = c.substring(1, c.length);
        if (c.indexOf(nameEQ) === 0) {
            return decodeURIComponent(c.substring(nameEQ.length, c.length));
        }
    }
    return null;
}

function deleteCookie(name) {
    document.cookie = `${name}=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/;`;
}