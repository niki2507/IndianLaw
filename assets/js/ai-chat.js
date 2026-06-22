
(function(){
  const chat=document.createElement('div');
  chat.className='ai-chat';
  chat.innerHTML=`
    <header>AI Assistant</header>
    <div class="messages"><div>Hi! Ask me about Indian laws.</div></div>
    <input placeholder="Type here..."/>
  `;
  document.body.appendChild(chat);
})();
