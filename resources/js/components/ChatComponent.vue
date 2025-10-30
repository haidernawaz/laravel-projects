<template>
  <div class="container py-4">
<!-- header -->
<div class="text-center mb-4">
  <h3 class="fw-bold">{{ user.name }}</h3>
  <button @click="clearChat">🗑 Clear Chat</button>
</div>  


    

    <!-- Messages -->
<div
  v-for="message in messages"
  :key="message.id"
  class="d-flex mb-3"
  :class="{
    'justify-content-start': message.sender_id !== currentUser.id,
    'justify-content-end': message.sender_id === currentUser.id
  }"
>
  <div
    class="p-2 rounded shadow-sm"
    :class="message.sender_id === currentUser.id 
      ? 'bg-primary text-white' 
      : 'bg-light text-dark'"
    style="max-width: 70%;"
  >
    <!-- Text -->
    <p v-if="message.message" class="mb-1">{{ message.message }}</p>

    <!-- File -->
    <div v-if="message.file_url">
      <a :href="message.file_url" target="_blank" class="d-block">
        <img 
          v-if="message.file_url.match(/\.(jpeg|jpg|png|gif)$/)" 
          :src="message.file_url" 
          alt="file" 
          class="img-fluid rounded mb-2"
        />
        <span v-else class="badge bg-secondary">📎 Download File</span>
      </a>
    </div>

    <!-- Timestamp -->
    <small class="text-muted">{{ formatTime(message.created_at) }}</small>

    <!-- 🗑 Delete button -->
    <button @click="deleteMessage(message.id)">❌</button>
  </div>
</div>



    <!-- Typing indicator -->
    <small v-if="isUserTyping" class="text-muted d-block mb-3">
      {{ user.name }} is typing...
    </small>

    <!-- Message form -->
    <form @submit.prevent="sendMessage" class="d-flex gap-2 align-items-center">
      <input 
        v-model="newMessage"
        @keydown="sendTypingEvent"
        type="text"
        class="form-control"
        placeholder="Type your message..."
      />
      <input 
        type="file" 
        ref="fileInput" 
        @change="handleFile" 
        class="form-control w-auto"
      />
      <button type="submit" class="btn btn-primary">Send</button>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
  user: { type: Object, required: true },
  currentUser: { type: Object, required: true }
});

const messages = ref([]);
const newMessage = ref('');
const isUserTyping = ref(false);
const file = ref(null);
const fileInput = ref(null);

// Fetch old messages
const fetchMessages = async () => {
  try {
    const response = await axios.get(`http://127.0.0.1:8000/messages/${props.user.id}`);
    messages.value = response.data;
  } catch (error) {
    console.error(error);
  }
};

const handleFile = (e) => {
  file.value = e.target.files[0];
};

// Send message (text + file)
const sendMessage = async () => {
  if (!newMessage.value.trim() && !file.value) return;

  try {
    let formData = new FormData();
    formData.append("message", newMessage.value);
    
    if (newMessage.value.trim()) {
  formData.append("message", newMessage.value);
    }

    if (file.value) {
      formData.append("file", file.value);
    }

    const response = await axios.post(
      `http://127.0.0.1:8000/messages/${props.user.id}`,
      formData,
      { headers: { "Content-Type": "multipart/form-data" } }
    );

    messages.value.push(response.data);
    newMessage.value = "";
    file.value = null;
    fileInput.value.value = ""; // reset file input
  } catch (error) {
    console.error(error);
  }
};

// delete one message (local update + server)
const deleteMessage = async (id) => {
  try {
    await axios.delete(`http://127.0.0.1:8000/messages/${id}`);
    messages.value = messages.value.filter(m => m.id !== id);
  } catch (e) {
    console.error('deleteMessage failed', e);
  }
};

// clear the whole conversation with this user
const clearChat = async () => {
  try {
    await axios.delete(`http://127.0.0.1:8000/messages/clear/${props.user.id}`);
    messages.value = []; // reset chat
  } catch (error) {
    console.error("clearChat failed", error);
  }
};


// Format time
const formatTime = (datetime) => {
  const option = { hour: '2-digit', minute: '2-digit' };
  return new Date(datetime).toLocaleTimeString([], option);
};

// Realtime listener
onMounted(() => {
  fetchMessages();

  Echo.private(`chat.${props.currentUser.id}`)
    .listen('.MessageSent', (response) => {
      messages.value.push(response.message);
    })
    .listen('.MessageDeleted', (response) => {
      messages.value = messages.value.filter(m => m.id !== response.messageId);
    })
    .listen('.ChatCleared', () => {
        messages.value = [];
    });
});
</script>
