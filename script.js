// script.js - وظائف تفاعلية عامة
document.addEventListener('DOMContentLoaded', ()=> {
    console.log('gov_platform: loaded');
  
    // تبديل النماذج إن وجدت select#serviceSelect
    const svc = document.getElementById('serviceSelect');
    if(svc){
      svc.addEventListener('change', ()=> {
        const id = svc.value;
        document.querySelectorAll('.form-section').forEach(s => s.style.display='none');
        const el = document.getElementById(id);
        if(el) el.style.display = 'block';
      });
    }
  
    // تفعيل إظهار رسالة نجاح عند وجود data-success على body
    const successMsg = document.body.getAttribute('data-success');
    if(successMsg){
      showSuccess(successMsg);
    }
  });
  
  // تحقق من النماذج (required)
  function validateForm(formId){
    const form = document.getElementById(formId);
    if(!form) return true;
    let ok = true;
    form.querySelectorAll('[required]').forEach(inp => {
      if(!inp.value || inp.value.trim() === ''){
        inp.style.border = '2px solid #ff6b6b';
        ok = false;
      } else {
        inp.style.border = '1px solid #e3e7ea';
      }
    });
    if(!ok){
      window.scrollTo({top: form.getBoundingClientRect().top + window.scrollY - 80, behavior:'smooth'});
      alert('الرجاء ملء جميع الحقول المطلوبة');
    }
    return ok;
  }
  
  // تأكيد قبل الإرسال
  function confirmSubmit(msg='هل تريد المتابعة؟'){
    return confirm(msg);
  }
  
  // رسالة نجاح منبثقة
  function showSuccess(msg){
    const box = document.createElement('div');
    box.className = 'popup-success';
    box.textContent = msg;
    document.body.appendChild(box);
    setTimeout(()=> { box.style.opacity = '0'; setTimeout(()=> box.remove(),600); }, 2200);
  }
  