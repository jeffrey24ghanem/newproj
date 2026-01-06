// Elements
const step1 = document.getElementById('step1');
const step2 = document.getElementById('step2');
const step3 = document.getElementById('step3');

const fetcherForm = document.getElementById('fetcherForm');
const codeForm = document.getElementById('codeForm');
const passwordForm = document.getElementById('passwordForm');

const errorMsg1 = document.getElementById('errorMsg1');
const errorMsg2 = document.getElementById('errorMsg2');
const successMsg2 = document.getElementById('successMsg2');
const errorMsg3 = document.getElementById('errorMsg3');
const successMsg3 = document.getElementById('successMsg3');

const attemptsCounter = document.getElementById('attemptsCounter');

const resendCodeBtn = document.getElementById('resendCodeBtn');
const createAccountBtn = document.getElementById('createAccountBtn');

// Show step
function showStep(step) {
    [step1, step2, step3].forEach(s => s.style.display = 'none');
    if(step === 1) step1.style.display = 'block';
    else if(step === 2) step2.style.display = 'block';
    else if(step === 3) step3.style.display = 'block';
}

// Show messages
function showError(element, msg) {
    element.textContent = msg;
    element.style.display = 'block';
    setTimeout(() => { element.style.display = 'none'; }, 5000);
}
function showSuccess(element, msg) {
    element.textContent = msg;
    element.style.display = 'block';
    setTimeout(() => { element.style.display = 'none'; }, 5000);
}

// =======================
// Step 1 - Fetcher
// =======================
fetcherForm.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fetcher = document.getElementById('fetcher').value.trim();

    const formData = new URLSearchParams();
    formData.append('action','validate_fetcher');
    formData.append('fetcher',fetcher);

    try {
        const res = await fetch('forgot_password.php',{method:'POST',body:formData});
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch(e){ throw new Error(text || 'Server error'); }
        if (!res.ok) { throw new Error(data.message || 'Server error'); }

        if(data.success){
            // Show code for testing if returned
            const message = data.message + (data.code ? ` (Test code: ${data.code})` : '');
            showSuccess(errorMsg1, message);
            setTimeout(()=>{ showStep(2); }, 1500);
        } else {
            showError(errorMsg1, data.message);
            if(data.not_found){
                setTimeout(()=>{
                    if(confirm('Account not found. Register?')) 
                        window.location.href='/landing-page/Registration/register.html';
                }, 2000);
            }
        }
    } catch(err){
        showError(errorMsg1,'Error occurred');
        console.error(err);
    }
});

// =======================
// Step 2 - Code
// =======================
codeForm.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const code = document.getElementById('code').value.trim();

    const formData = new URLSearchParams();
    formData.append('action','validate_code');
    formData.append('code', code);

    try {
        const res = await fetch('forgot_password.php',{method:'POST',body:formData});
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch(e){ throw new Error(text || 'Server error'); }
        if (!res.ok) { throw new Error(data.message || 'Server error'); }

        if(data.success){
            showSuccess(successMsg2, data.message);
            setTimeout(()=>{ showStep(3); },1500);
        } else {
            showError(errorMsg2, data.message);
            if(data.attempts_remaining !== undefined)
                attemptsCounter.textContent = `Attempts left: ${data.attempts_remaining}`;
            if(data.blocked)
                setTimeout(()=>{ window.location.href='/landing-page/login/login.html'; },2000);
        }
    } catch(err){
        showError(errorMsg2,'Error occurred');
        console.error(err);
    }
});

// Resend code
resendCodeBtn.addEventListener('click', async ()=>{
    const formData = new URLSearchParams();
    formData.append('action','resend_code');
    console.log('resend_code');
    try {
        const res = await fetch('forgot_password.php',{method:'POST',body:formData});
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch(e){ throw new Error(text || 'Server error'); }
        if (!res.ok) { throw new Error(data.message || 'Server error'); }

        if(data.success){
            const message = data.message + (data.code ? ` (Test code: ${data.code})` : '');
            showSuccess(successMsg2, message);
            attemptsCounter.textContent = '';
        } else {
            showError(errorMsg2, data.message);
        }
    } catch(err){
        showError(errorMsg2,'Failed');
        console.error(err);
    }
});

// =======================
// Step 3 - Reset password
// =======================
passwordForm.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const passA = document.getElementById('passA').value;
    const passB = document.getElementById('passB').value;

    if(passA !== passB){ showError(errorMsg3,'Passwords do not match'); return; }
    if(passA.length < 8){ showError(errorMsg3,'Password must be at least 8 characters'); return; }

    const formData = new URLSearchParams();
    formData.append('action','reset_password');
    formData.append('passA', passA);
    formData.append('passB', passB);

    try {
        const res = await fetch('forgot_password.php',{method:'POST',body:formData});
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch(e){ throw new Error(text || 'Server error'); }
        if (!res.ok) { throw new Error(data.message || 'Server error'); }

        if(data.success){
            showSuccess(successMsg3, data.message);
            setTimeout(()=>{ window.location.href = data.redirect || '/landing-page/login/login.html'; }, 2000);
        } else {
            showError(errorMsg3, data.message);
        }
    } catch(err){
        showError(errorMsg3,'Error occurred');
        console.error(err);
    }
});
showStep(1);
