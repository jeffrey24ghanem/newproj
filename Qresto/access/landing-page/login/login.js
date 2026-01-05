let signInBtn=document.querySelector('.sign-in-js');
let remberBtn=document.querySelector('.remember-me-js');
let email=document.querySelector('.email-js');
let pass=document.querySelector('.pass-js');
const data=JSON.parse(localStorage.getItem('data')) || [];

signInBtn.addEventListener('click',()=>{
    if(email.value==='' || pass.value===''){
        alert('Please enter the remaining fields');
    }else{
        addUser();
        saveToStorage();
    }
});

remberBtn.addEventListener('change',()=>{
    if(remberBtn.checked){
        let matchingData;

        data.forEach((value)=>{
            if(value.email===email.value){
                matchingData=value;
            }
        });

        email.value=matchingData.email;
        pass.value=matchingData.pass;
    }
});

function saveToStorage(){
    localStorage.setItem('data',JSON.stringify(data));
}

function addUser(){
    let occured;

    data.forEach((value)=>{
        if(value.email === email.value){
            occured=true;
        }
    });
    if(!occured){
        data.push({
            email:email.value,
            pass:pass.value
        });
    }
}

console.log(data);