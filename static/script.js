/**
 * Article Summary Extension - Frontend JavaScript
 * Article Summary Extension - 前端JavaScript
 */

// Initialize summarize buttons when DOM is loaded
// 当DOM加载完成时初始化总结按钮
if (document.readyState && document.readyState !== 'loading') {
  configureSummarizeButtons();
} else {
  document.addEventListener('DOMContentLoaded', configureSummarizeButtons, false);
}

/**
 * Per-article summary state, keyed by entry id.
 * Values: 'loading' | 'done' | 'error'.
 * Used to avoid summarizing the same article twice (auto trigger).
 * 按文章 id 记录的总结状态，用于避免自动总结重复触发。
 */
var summaryStates = {};

/**
 * Configure event listeners for summarize buttons
 * 为总结按钮配置事件监听器
 */
function configureSummarizeButtons() {
  document.getElementById('global').addEventListener('click', function (e) {
    for (var target = e.target; target && target != this; target = target.parentNode) {
      // Handle summarize button click
      // 处理总结按钮点击
      if (target.matches('.oai-summary-btn')) {
        e.preventDefault();
        e.stopPropagation();
        if (target.dataset.request) {
          summarizeButtonClick(target);
        }
        break;
      }
    }
  }, false);

  // Auto-summarize when an article is opened (normal view only).
  // FreshRSS dispatches 'freshrss:openArticle' on the .flux element when it
  // becomes the currently active article.
  // 普通视图中打开文章时自动总结：FreshRSS 在文章成为当前项时于 .flux 上派发该事件。
  document.addEventListener('freshrss:openArticle', function (e) {
    maybeAutoSummarize(e.target);
  }, false);
}

/**
 * Auto-summarize an article if eligible and not already handled.
 * 若文章可自动总结且尚未处理，则自动开始总结。
 *
 * @param {HTMLElement} fluxEl - The .flux element that was opened
 */
function maybeAutoSummarize(fluxEl) {
  if (!fluxEl || typeof context === 'undefined' || context.current_view !== 'normal') {
    return;
  }
  var btn = fluxEl.querySelector('.oai-summary-btn');
  if (!btn || btn.dataset.auto !== '1') {
    return;
  }
  var entryId = btn.dataset.entry || null;
  // Skip if already loading or done. On 'error' we retry automatically (per spec).
  // 若正在加载或已完成则跳过；'error' 状态下重新打开自动重试。
  if (entryId !== null && summaryStates[entryId] && summaryStates[entryId] !== 'error') {
    return;
  }
  summarizeButtonClick(btn);
}


/**
 * Create (once) the single-line "thinking" status row above the summary.
 * Layout: 💭 <spinner> 思考中… 1.5s  <last reasoning line>
 * 在总结正文上方创建（仅一次）单行思考状态条。
 *
 * @param {HTMLElement} container - The summary container element
 * @returns {HTMLElement} The reasoning row element
 */
function ensureReasoningLine(container) {
  var line = container.querySelector('.oai-reasoning-line');
  if (line) {
    return line;
  }
  line = document.createElement('div');
  line.className = 'oai-reasoning-line';

  // Header row (always visible, clickable) + collapsible body.
  // 头部行（始终可见、可点击）+ 可折叠的正文区。
  line.innerHTML =
    '<div class="oai-reasoning-head">'
    + '<span class="oai-reasoning-icon">💭</span>'
    + '<span class="oai-reasoning-spinner"></span>'
    + '<span class="oai-reasoning-label"></span>'
    + '<span class="oai-reasoning-text"></span>'
    + '<span class="oai-reasoning-toggle">▸</span>'
    + '</div>'
    + '<div class="oai-reasoning-body"></div>';

  // Clicking anywhere on the header toggles the body.
  // Stop propagation so FreshRSS does not collapse the whole article.
  // 点击头部任意位置切换展开；阻止冒泡以免 FreshRSS 折叠整篇文章。
  var head = line.querySelector('.oai-reasoning-head');
  head.addEventListener('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    toggleReasoning(line);
  }, false);

  // Keep it above the answer.
  // 保持在正文上方。
  var content = container.querySelector('.oai-summary-content');
  if (content) {
    container.insertBefore(line, content);
  } else {
    container.appendChild(line);
  }
  return line;
}

/**
 * Toggle the collapsible reasoning body.
 * 切换思考区展开/折叠。
 *
 * @param {HTMLElement} line - The reasoning line element
 */
function toggleReasoning(line) {
  var open = !line.classList.contains('oai-reasoning-open');
  line.classList.toggle('oai-reasoning-open', open);
  line.querySelector('.oai-reasoning-toggle').textContent = open ? '▾' : '▸';
}

/**
 * Take the last non-empty line of accumulated reasoning text.
 * 取思考文本的最后一个非空行。
 *
 * @param {string} reasoning
 * @returns {string}
 */
function lastReasoningLine(reasoning) {
  var lines = String(reasoning).split(/\r?\n/);
  for (var i = lines.length - 1; i >= 0; i--) {
    var line = lines[i].trim();
    if (line) {
      return line;
    }
  }
  return '';
}

/**
 * Update the single-line thinking row.
 * 更新单行思考状态条。
 *
 * @param {HTMLElement} container - The summary container element
 * @param {string} reasoning - Accumulated reasoning_content
 * @param {boolean} done - True once the answer started (stop the spinner/timer)
 */
function updateReasoningLine(container, reasoning, done) {
  var line = ensureReasoningLine(container);

  // Any upstream response (thinking or answer) supersedes the "loading" text.
  // 上游一旦有响应（思考或正文），就不再显示“加载中…”。
  clearLoadingText(container);

  // Start the clock on first sight of reasoning text.
  // 首次出现思考文本时开始计时。
  if (line._startedAt === undefined) {
    line._startedAt = Date.now();
  }

  var label = line.querySelector('.oai-reasoning-label');
  var textEl = line.querySelector('.oai-reasoning-text');
  var bodyEl = line.querySelector('.oai-reasoning-body');
  var elapsed = (Date.now() - line._startedAt) / 1000;

  label.textContent = (done ? '思考了 ' : '思考中… ') + elapsed.toFixed(1) + 's';
  textEl.textContent = lastReasoningLine(reasoning);
  // Full thinking text goes into the collapsible body.
  // 完整思考内容写入可折叠区域。
  bodyEl.textContent = reasoning;
  line.style.display = '';

  if (!done) {
    return;
  }

  // Freeze the spinner but keep the row visible. Enforce a 1s minimum so a
  // very fast model does not make the row flash by unseen.
  // 定格 spinner 但保留该行；不足 1 秒则延后定格，避免一闪而过。
  var finish = function () {
    line.classList.add('oai-reasoning-done');
    var frozen = (Date.now() - line._startedAt) / 1000;
    label.textContent = '思考了 ' + frozen.toFixed(1) + 's';
  };
  var remainingMs = 1000 - (Date.now() - line._startedAt);
  if (remainingMs > 0) {
    setTimeout(finish, remainingMs);
  } else {
    finish();
  }
}

/**
 * Remove the placeholder "loading…" text from the answer area.
 * Called as soon as the upstream starts sending anything (thinking or answer).
 * 清除正文区的“加载中…”占位文本；上游一旦有响应即调用。
 *
 * @param {HTMLElement} container - The summary container element
 */
function clearLoadingText(container) {
  var content = container.querySelector('.oai-summary-content');
  if (!content) {
    return;
  }
  // Only clear the placeholder, never real summary content.
  // 只清除占位文本，绝不清除真实总结内容。
  if (!content.dataset.hasAnswer) {
    content.textContent = '';
  }
}

/**
 * Escape text for safe insertion as HTML.
 * 转义文本以便安全插入 HTML。
 *
 * @param {string} s
 * @returns {string}
 */
function escapeHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

/**
 * Set the state of the AI summary component
 * 设置AI总结组件的状态
 * 
 * @param {HTMLElement} container - The summary container element
 * @param {number} statusType - Status type: 1=loading, 2=error, 0=success
 * @param {string} statusMsg - Status message to display
 * @param {string} summaryText - Summary text to display when completed
 */
function setOaiState(container, statusType, statusMsg, summaryText) {
  const button = container.querySelector('.oai-summary-btn');
  const content = container.querySelector('.oai-summary-content');
  
  // Set different states based on statusType
  // 根据statusType设置不同状态
  if (statusType === 1) {
    // Loading state
    // 加载状态
    container.classList.add('oai-loading');
    container.classList.remove('oai-error');
    content.innerHTML = statusMsg;
    // New run: forget any previous answer marker so the placeholder can be cleared.
    // 新一次请求：清除上次的正文标记，保证占位文本能被正常清除。
    delete content.dataset.hasAnswer;
    button.disabled = true;
  } else if (statusType === 2) {
    // Error state
    // 错误状态
    container.classList.remove('oai-loading');
    container.classList.add('oai-error');
    content.innerHTML = statusMsg;
    button.disabled = false;
  } else {
    // Streaming / success state.
    // IMPORTANT: do NOT remove 'oai-loading' until the stream is finished.
    // While streaming we call this on every chunk; removing the class here
    // would let the user click again and fire a duplicate request.
    // 流式/成功状态：流未结束前不要移除 oai-loading，
    // 否则流式过程中可再次点击导致重复请求。
    container.classList.remove('oai-error');

    // Real content is arriving: drop the "loading…" placeholder.
    // 真实内容到达：移除“加载中…”占位文本。
    if (summaryText) {
      content.dataset.hasAnswer = '1';
    } else {
      clearLoadingText(container);
    }

    if (statusMsg === 'finish') {
      container.classList.remove('oai-loading');
      button.disabled = false;
    }
  }

  // Update content with summary text if provided
  // Note: summaryText from marked.parse() is already HTML, no need to convert newlines
  if (summaryText) {
    content.innerHTML = summaryText;
  }
}

/**
 * Handle summarize button click event
 * 处理总结按钮点击事件
 * 
 * @param {HTMLElement} target - The clicked button element
 */
async function summarizeButtonClick(target) {
  var container = target.parentNode;
  var entryId = target.dataset ? target.dataset.entry : null;

  // Prevent multiple requests while loading.
  // Check both the CSS class and the recorded state, because the class is a
  // rendering concern while the state is the source of truth.
  // 防止加载中重复请求：同时检查 CSS 类与状态表（状态表为准）。
  if (container.classList.contains('oai-loading') ||
      (entryId && summaryStates[entryId] === 'loading')) {
    return;
  }

  // Set loading state
  // 设置加载状态
  const loadingText = container.querySelector('.oai-summary-btn').dataset.loadingText;
  setOaiState(container, 1, loadingText, null);
  setSummaryState(container, 'loading');

  // Get the request URL and prepare data
  // 获取请求URL并准备数据
  var url = target.dataset.request;
  var data = {
    ajax: true,
    _csrf: context.csrf
  };

  try {
    // Send request to PHP backend
    // 向PHP后端发送请求
    const response = await axios.post(url, data, {
      headers: {
        'Content-Type': 'application/json'
      }
    });

    const xresp = response.data;
    console.log(xresp);

    // Check if response is valid
    // 检查响应是否有效
    if (response.status !== 200 || !xresp.response || !xresp.response.data) {
      const requestFailedText = container.querySelector('.oai-summary-btn').dataset.requestFailedText;
      throw new Error(requestFailedText);
    }

    // Handle error response
    // 处理错误响应
    if (xresp.response.error) {
      setOaiState(container, 2, xresp.response.data, null);
      setSummaryState(container, 'error');
    } else {
      // Parse parameters returned by PHP
      // 解析PHP返回的参数
      const oaiParams = xresp.response.data;
      const oaiProvider = xresp.response.provider;
      
      // Send request to appropriate AI provider
      // 向合适的AI提供商发送请求
      if (oaiProvider === 'openai') {
        await sendOpenAIRequest(container, oaiParams);
      } else if (oaiProvider === 'gemini') {
        await sendGeminiRequest(container, oaiParams);
      } else {
        await sendOllamaRequest(container, oaiParams);
      }
    }
  } catch (error) {
    console.error(error);
    // Show more specific error message
    // 显示更具体的错误信息
    const errorMsg = error.response?.data?.error?.message || 
                    error.message || 
                    'Request Failed';
    setOaiState(container, 2, errorMsg, null);
    setSummaryState(container, 'error');
  }
}

/**
 * Record the summary state for the article this container belongs to.
 * 记录该容器所属文章的总结状态。
 *
 * @param {HTMLElement} container - The summary container element
 * @param {string} state - 'loading' | 'done' | 'error'
 */
function setSummaryState(container, state) {
  const btn = container.querySelector('.oai-summary-btn');
  const entryId = btn && btn.dataset ? btn.dataset.entry : null;
  if (entryId) {
    summaryStates[entryId] = state;
  }
}

/**
 * Send summarization request to OpenAI API
 * 向OpenAI API发送总结请求
 * 
 * @param {HTMLElement} container - The summary container element
 * @param {Object} oaiParams - OpenAI API parameters
 */
async function sendOpenAIRequest(container, oaiParams) {
  try {
    // Prepare request body by removing URL and key
    // 准备请求体，移除URL和密钥
    let body = JSON.parse(JSON.stringify(oaiParams));
    delete body['oai_url'];
    delete body['oai_key'];
    body["stream"] = true; // Ensure stream is true for OpenAI API
    
    // Send POST request to OpenAI API
    // 向OpenAI API发送POST请求
    const response = await fetch(oaiParams.oai_url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${oaiParams.oai_key}`
      },
      body: JSON.stringify(body)
    });

    if (!response.ok) {
      throw new Error('Request Failed');
    }

    // Process streaming response with buffer
    // 使用缓冲区处理流式响应
    const reader = response.body.getReader();
    const decoder = new TextDecoder('utf-8');
    let text = '';
    let reasoning = '';
    let hasContent = false;
    let buffer = '';

    while (true) {
      const { done, value } = await reader.read();
      if (done) {
        // Complete the summary process
        // 完成总结过程
        setOaiState(container, 0, 'finish', null);
        setSummaryState(container, 'done');
        break;
      }
      
      // Append new data to buffer
      // 将新数据添加到缓冲区
      buffer += decoder.decode(value, { stream: true });
      
      // Process each line in buffer
      // 处理缓冲区中的每一行
      let endIndex;
      while ((endIndex = buffer.indexOf('\n')) !== -1) {
        const line = buffer.slice(0, endIndex).trim();
        buffer = buffer.slice(endIndex + 1);
        
        // Skip empty lines
        // 跳过空行
        if (!line) continue;
        
        // Check for done signal
        // 检查是否完成
        if (line === 'data: [DONE]') {
          break;
        }
        
        // Extract JSON data from line (remove "data: " prefix)
        // 从行中提取JSON数据（移除"data: "前缀）
        if (line.startsWith('data: ')) {
          const jsonString = line.slice(6).trim();
          try {
            const json = JSON.parse(jsonString);
            if (json.choices && json.choices[0].delta) {
              const delta = json.choices[0].delta;
              // Reasoning and answer are rendered in SEPARATE regions and both
              // keep streaming in parallel — the answer never clears the
              // reasoning row.
              // 思考与正文分别渲染到独立区域，并行流式；正文不再清除思考。
              if (delta.reasoning_content) {
                reasoning += delta.reasoning_content;
                updateReasoningLine(container, reasoning, hasContent);
              }
              if (delta.content) {
                if (!hasContent) {
                  // First answer token: freeze the thinking timer, but keep the
                  // row visible with its last line.
                  // 正文第一个字到达：定格思考计时，但保留该行与末行文本。
                  hasContent = true;
                  updateReasoningLine(container, reasoning, true);
                }
                text += delta.content;
                // Update the summary content
                // 更新总结内容
                var contentEl = container.querySelector('.oai-summary-content');
                if (contentEl) {
                  contentEl.dataset.hasAnswer = '1';
                }
                setOaiState(container, 0, null, marked.parse(text));
              }
            }
          } catch (e) {
            // If JSON parsing fails, output the error
            // 如果JSON解析失败，输出错误
            console.error('Error parsing OpenAI response:', e, 'Line:', jsonString);
          }
        }
      }
    }
  } catch (error) {
    console.error(error);
    // Show more specific error message
    // 显示更具体的错误信息
    const errorMsg = error.response?.data?.error?.message || 
                    error.message || 
                    'Request Failed';
    setOaiState(container, 2, errorMsg, null);
  }
}


/**
 * Send summarization request to Ollama API
 * 向Ollama API发送总结请求
 * 
 * @param {HTMLElement} container - The summary container element
 * @param {Object} oaiParams - Ollama API parameters
 */
async function sendOllamaRequest(container, oaiParams){
  try {
    // Send POST request to Ollama API
    // 向Ollama API发送POST请求
    const headers = {
      'Content-Type': 'application/json'
    };
    
    // Only add Authorization header if API key exists
    // 只有当API key存在时才添加Authorization头
    if (oaiParams.oai_key && oaiParams.oai_key.trim() !== '') {
      headers['Authorization'] = `Bearer ${oaiParams.oai_key}`;
    }
    
    const response = await fetch(oaiParams.oai_url, {
      method: 'POST',
      headers: headers,
      body: JSON.stringify(oaiParams)
    });

    if (!response.ok) {
      throw new Error('Request Failed');
    }

    // Process streaming response with buffer
    // 使用缓冲区处理流式响应
    const reader = response.body.getReader();
    const decoder = new TextDecoder('utf-8');
    let text = '';
    let buffer = '';

    while (true) {
      const { done, value } = await reader.read();
      if (done) {
        // Complete the summary process
        // 完成总结过程
        setOaiState(container, 0, 'finish', null);
        setSummaryState(container, 'done');
        break;
      }
      
      // Append new data to buffer
      // 将新数据添加到缓冲区
      buffer += decoder.decode(value, { stream: true });
      
      // Process complete JSON objects from the buffer
      // 从缓冲区处理完整的JSON对象
      let endIndex;
      while ((endIndex = buffer.indexOf('\n')) !== -1) {
        const jsonString = buffer.slice(0, endIndex).trim();
        try {
          if (jsonString) {
            const json = JSON.parse(jsonString);
            text += json.response;
            
            // Update the summary content
            // 更新总结内容
            setOaiState(container, 0, null, marked.parse(text));
          }
        } catch (e) {
          // If JSON parsing fails, output the error and keep the chunk for future attempts
          // 如果JSON解析失败，输出错误并保留该块用于后续尝试
          console.error('Error parsing JSON:', e, 'Chunk:', jsonString);
        }
        
        // Remove the processed part from the buffer
        // 从缓冲区移除已处理的部分
        buffer = buffer.slice(endIndex + 1); // +1 to remove the newline character
      }
    }
  } catch (error) {
    console.error(error);
    // Show more specific error message
    // 显示更具体的错误信息
    const errorMsg = error.response?.data?.error?.message || 
                    error.message || 
                    'Request Failed';
    setOaiState(container, 2, errorMsg, null);
  }
}

/**
 * Send summarization request to Gemini API
 * 向Gemini API发送总结请求
 * 
 * @param {HTMLElement} container - The summary container element
 * @param {Object} oaiParams - Gemini API parameters
 */
async function sendGeminiRequest(container, oaiParams) {
  try {
    const url = `${oaiParams.oai_url}?key=${oaiParams.oai_key}&alt=sse`;
    const body = {
      systemInstruction: { parts: [{ text: oaiParams.systemInstruction }] },
      contents: [{ parts: [{ text: oaiParams.prompt }] }]
    };

    // Send POST request to Gemini API
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(body)
    });

    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      const errorMsg = errorData.error?.message || 'Request Failed';
      throw new Error(errorMsg);
    }

    // Process streaming response with buffer
    const reader = response.body.getReader();
    const decoder = new TextDecoder('utf-8');
    let text = '';
    let buffer = '';

    while (true) {
      const { done, value } = await reader.read();
      if (done) {
        setOaiState(container, 0, 'finish', null);
        setSummaryState(container, 'done');
        break;
      }

      buffer += decoder.decode(value, { stream: true });

      let endIndex;
      while ((endIndex = buffer.indexOf('\n')) !== -1) {
        const line = buffer.slice(0, endIndex).trim();
        buffer = buffer.slice(endIndex + 1);

        if (!line) continue;

        if (line.startsWith('data: ')) {
          const jsonString = line.slice(6).trim();
          if (jsonString) {
            try {
              const json = JSON.parse(jsonString);
              if (json.candidates && json.candidates[0] && json.candidates[0].content && json.candidates[0].content.parts && json.candidates[0].content.parts[0]) {
                const chunkText = json.candidates[0].content.parts[0].text;
                if (chunkText) {
                  text += chunkText;
                  setOaiState(container, 0, null, marked.parse(text));
                }
              }
            } catch (e) {
              console.error('Error parsing Gemini response:', e, 'Line:', jsonString);
            }
          }
        }
      }
    }
  } catch (error) {
    console.error(error);
    const errorMsg = error.message || 'Request Failed';
    setOaiState(container, 2, errorMsg, null);
  }
}
