const form=document.getElementById('settings');
const msg=document.getElementById('message');
const button=form.querySelector('button');
async function settings(save){
    button.disabled=true;
    try{
        const response=await fetch(form.action,save?{method:'POST',body:new FormData(form)}:{cache:'no-store'});
        if(response.status===401){location.replace('../../car_management/View/login.php');return;}
        const data=await response.json();
        if(data.error){msg.textContent=data.error;return;}
        if(save){
            form.reset();
            alert('Account updated. Please sign in again.');
            location.replace('../../car_management/View/login.php');return;
        }
        for(const key of ['name','email','username','token'])form.elements.namedItem(key).value=data[key];
    }catch{msg.textContent='Could not confirm the update. Check Apache and MySQL.';}
    finally{button.disabled=!form.elements.token.value;}
}
form.onsubmit=event=>{event.preventDefault();settings(true);};
settings(false);
