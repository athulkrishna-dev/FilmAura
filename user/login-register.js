const wrapper= document.querySelector('.wrapper');
const loginlink= document.querySelector('#login-link');
const registerlink= document.querySelector('#register-link');
const btnlogin= document.querySelector('.btnlogin');
const closeicon= document.querySelector('.close_icon');
const btnregister=document.querySelector('#reg');

registerlink.addEventListener('click', ()=> {
    wrapper.classList.add('active');
});

loginlink.addEventListener('click', ()=> {
    wrapper.classList.remove('active');
});


btnregister.addEventListener('click', ()=> {
    wrapper.classList.add('active-btn');
});


function showForm(formId) {
          event.preventDefault();
            const forms = document.querySelectorAll('.form-container');
            const tabs = document.querySelectorAll('.tab-btn');

            forms.forEach(form => form.classList.remove('active'));
            tabs.forEach(tab => tab.classList.remove('active'));

            document.getElementById(formId).classList.add('active');
            event.target.classList.add('active');
        }