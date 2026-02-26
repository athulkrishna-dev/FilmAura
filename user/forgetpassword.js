const wrapper= document.querySelector('.wrapper');
const btnforgetpassword=document.querySelector('#btn_forgetpassword');
const btnback= document.querySelector('#btn-back');


btnforgetpassword.addEventListener('click', (event)=> {
    event.preventDefault();
    wrapper.classList.add('active-update');
});

btnback.addEventListener('click', (event)=> {
    event.preventDefault();
    wrapper.classList.remove('active-update');
});

