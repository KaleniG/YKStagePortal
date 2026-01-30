class SharedAsyncPool {
  #stopped = false;

  #limit;
  #running = 0;

  #callers = new Map();
  #order = [];
  #rrIndex = 0;
  #nextCallerId = 1;

  constructor(limit) {
    this.#limit = limit;
  }

  registerCaller() {
    const id = this.#nextCallerId++;

    this.#callers.set(id, []);
    this.#order.push(id);

    return id;
  }

  #deleteCaller(callerId) {
    this.#callers.delete(callerId);
    const idx = this.#order.indexOf(callerId);

    if (idx !== -1) {
      this.#order.splice(idx, 1);

      if (this.#rrIndex >= this.#order.length) {
        this.#rrIndex = 0;
      }
    }
  }

  #addTask(callerId, func) {
    return new Promise((resolve, reject) => {
      const queue = this.#callers.get(callerId);

      if (!queue) {
        reject(new DOMException("Caller removed", "AbortError"));
        return;
      }

      queue.push({ func, resolve, reject });
      this.#drain();
    });
  }

  #getNextTask() {
    if (this.#order.length === 0) return null;

    let attempts = this.#order.length;

    while (attempts--) {
      if (this.#rrIndex >= this.#order.length) {
        this.#rrIndex = 0;
      }

      const callerId = this.#order[this.#rrIndex];
      this.#rrIndex = (this.#rrIndex + 1) % this.#order.length;

      const queue = this.#callers.get(callerId);

      if (!queue) {
        this.#deleteCaller(callerId);
        continue;
      }

      if (queue.length > 0) {
        return { callerId, task: queue.shift() };
      }
    }

    return null;
  }

  async #drain() {
    while (this.#running < this.#limit) {
      const next = this.#getNextTask();
      if (!next) return;

      const { callerId, task } = next;
      this.#running++;

      task.func()
        .then(task.resolve)
        .catch(task.reject)
        .finally(() => {
          this.#running--;

          const q = this.#callers.get(callerId);
          if (!q || q.length === 0) {
            this.#deleteCaller(callerId);
          }

          this.#drain();
        });
    }
  }

  cancelCallerTasks(callerId) {
    const queue = this.#callers.get(callerId);
    if (!queue) return;

    for (const task of queue) {
      task.reject(new DOMException("Aborted", "AbortError"));
    }

    this.#callers.set(callerId, []);
  }

  async runArray(callerID, array, iterFunc) {
    const id = callerID ?? this.registerCaller();

    const promises = array.map(el =>
      this.#addTask(id, () => iterFunc(el))
    );

    return Promise.all(promises)
      .finally(() => {
        this.#deleteCaller(id);
      });
  }

  async runSingle(callerID, func) {
    const id = callerID ?? this.registerCaller();

    return this.#addTask(id, func)
      .finally(() => {
        this.#deleteCaller(id);
      });
  }

  isBusy() {
    if (this.#stopped) return false;
    if (this.#running > 0) return true;

    for (const [, queue] of this.#callers) {
      if (queue.length > 0) return true;
    }
    return false;
  }

  tryStop() {
    if (this.isBusy()) return;

    this.#callers.clear();
    this.#order = [];
    this.#rrIndex = 0;
    this.#running = 0;
    this.#stopped = true;
  }
}

class StorageAPI {
  static #CHUNK_SIZE = 2 * 1024 * 1024;
  static #FILE_TIMEOUT = 45000; //milliseconds
  static #RETRY_ATTEMPTS = 3;
  static #RETRY_DELAY = 900; //milliseconds
  static get #CSRF() { return yii.getCsrfToken(); }

  static #activeOperations = new Map();
  static #asyncPool = new SharedAsyncPool(4);

  static async RegisterFiles(folder_id, files) {
    try {
      if (!folder_id) throw new Error("Cartella invalida");
      if (!files) throw new Error("File invalidi o assenti");

      let attempts = 0;
      let filesInfo = [];

      const buildFormData = () => {
        const fd = new FormData();
        fd.append('_csrf', StorageAPI.#CSRF);
        fd.append('folder_id', folder_id);
        fd.append('files', JSON.stringify(filesInfo));
        fd.append('attempts', attempts);
        return fd;
      };

      const getFileInfo = async (file) => {
        const totalChunks = Math.ceil(file.size / StorageAPI.#CHUNK_SIZE);

        const fileInfo = {
          name: file.name,
          size: file.size,
          modified_at: file.lastModified,
          parts: totalChunks
        };

        return fileInfo;
      };

      filesInfo = await Promise.all(files.map(getFileInfo));

      const sendRequest = () => new Promise((resolve, reject) => {
        $.ajax({
          url: "/storage/register-files",
          type: "POST",
          data: buildFormData(),
          processData: false,
          contentType: false,
          success: (response) => resolve(response),
          error: (xhr, status, err) =>
            reject(new Error(xhr.responseText || err)),
        });
      });

      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          const response = await sendRequest();

          if (!response.success) {
            if (response.type === "logic") {
              attempts = StorageAPI.#RETRY_ATTEMPTS;
            }
            throw new Error(response.message);
          }

          return response;

        } catch (err) {
          attempts++;

          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;

          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }
    } catch (err) {
      showError(err.message || err);
      return false;
    }
  }

  static async UploadMultipartFiles(upload_spec, files, progress_callback = null) {
    try {
      if (!files || !upload_spec) throw new Error("Invalid files or upload specification");

      const allFilePromises = [];
      const allFilesProgress = [];
      const allFiles = [];
      const completedChunksMap = {};

      for (let fileIndex = 0; fileIndex < files.length; fileIndex++) {
        const file = files[fileIndex];
        const totalChunks = Math.ceil(file.size / StorageAPI.#CHUNK_SIZE);
        const dataSpec = upload_spec.data[fileIndex];
        const version_id = dataSpec.version_id;

        const { restored, incomplete, falsely_incomplete: falselyIncomplete, new_version: newVersion, new_file: newFile } = dataSpec;

        if (restored || falselyIncomplete) continue;

        let chunks = [];

        if (incomplete) {
          const missingParts = dataSpec.missing_parts || [];
          for (const range of missingParts) {
            if (Array.isArray(range)) {
              for (let j = range[0]; j <= range[1]; j++) {
                chunks.push({
                  part: j,
                  chunk: file.slice(j * StorageAPI.#CHUNK_SIZE, (j + 1) * StorageAPI.#CHUNK_SIZE)
                });
              }
            } else {
              chunks.push({
                part: range,
                chunk: file.slice(range * StorageAPI.#CHUNK_SIZE, (range + 1) * StorageAPI.#CHUNK_SIZE)
              });
            }
          }
        } else if (newVersion || newFile) {
          chunks = Array.from({ length: totalChunks }, (_, part) => ({
            part,
            chunk: file.slice(part * StorageAPI.#CHUNK_SIZE, (part + 1) * StorageAPI.#CHUNK_SIZE)
          }));
        }

        completedChunksMap[version_id] = incomplete ? dataSpec.loaded_count : 0;
        allFilesProgress.push({ version_id, progress: (completedChunksMap[version_id] / totalChunks) * 100 });
        allFiles.push({ version_id });

        StorageAPI.#activeOperations[version_id] = { version_id: version_id, controller: new AbortController(), upload: true };

        const controller = StorageAPI.#activeOperations[version_id].controller;

        const callerId = StorageAPI.#asyncPool.registerCaller();
        const promise = StorageAPI.#asyncPool.runArray(callerId, chunks, async ({ part, chunk }) => {
          if (controller?.signal.aborted) {
            throw new DOMException("Aborted", "AbortError");
          }

          let attempts = 0;

          const sendChunk = () => new Promise((resolve, reject) => {
            const fd = new FormData();
            fd.append("_csrf", StorageAPI.#CSRF);
            fd.append("version_id", version_id);
            fd.append("part", part);
            fd.append("chunk", chunk, "chunk");
            fd.append("attempts", attempts);

            const xhr = $.ajax({
              url: "/storage/upload-chunk",
              type: "POST",
              data: fd,
              processData: false,
              contentType: false,
              success: response => {
                if (response.success) resolve(response);
                else {
                  if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
                  reject(new Error(response.message || "Unknown error"));
                }
              },
              error: (xhr, status, error) => {
                if (status === "abort") {
                  reject(new DOMException("Aborted", "AbortError"));
                } else {
                  reject(new Error(xhr.responseText || error));
                }
              }
            });

            if (controller) {
              controller.signal.addEventListener(
                "abort",
                () => xhr.abort(),
                { once: true }
              );
            }
          });

          try {
            while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
              try {
                await sendChunk();

                completedChunksMap[version_id]++;
                const progress = (completedChunksMap[version_id] / totalChunks) * 100;

                const idx = allFilesProgress.findIndex(el => el.version_id === version_id);
                if (idx !== -1) allFilesProgress[idx] = { version_id: version_id, progress: progress };

                if (progress_callback) progress_callback([...allFilesProgress]);
                break;
              } catch (err) {
                if (err.name == "AbortError") {
                  StorageAPI.#asyncPool.cancelCallerTasks(callerId);
                  const idx = allFilesProgress.findIndex(el => el.version_id === version_id);
                  if (idx !== -1) allFilesProgress.splice(idx, 1);

                  if (progress_callback) progress_callback([...allFilesProgress]);

                  const index = allFiles.findIndex(f => f.version_id === version_id);
                  if (index !== -1) allFiles.splice(index, 1);

                  delete completedChunksMap[version_id];
                  break;
                }
                attempts++;
                if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
                await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
              }
            }
          } catch (err) {
            StorageAPI.#asyncPool.cancelCallerTasks(callerId);
            const idx = allFilesProgress.findIndex(el => el.version_id === version_id);
            if (idx !== -1) allFilesProgress.splice(idx, 1);

            const index = allFiles.findIndex(f => f.version_id === version_id);
            if (index !== -1) allFiles.splice(index, 1);

            delete completedChunksMap[version_id];
          }

        });

        allFilePromises.push(promise);
      }

      if (progress_callback) progress_callback([...allFilesProgress]);

      await Promise.allSettled(allFilePromises);

      const ops = Object.values(StorageAPI.#activeOperations);
      const isRevertAll = ops.reduce((result, op) => {
        if (!op.upload) return result; // ignore non-upload ops
        return result && !op.controller.signal.aborted;
      }, false);

      if (isRevertAll) allFiles.splice(0, allFiles.length);

      if (allFiles.length === 0) return false; // PREVOIOUSLY TRUE FOR SOME REASON

      // Validate uploads on server
      let attempts = 0;
      const sendValidation = () => new Promise((resolve, reject) => {
        const fd = new FormData();
        fd.append("_csrf", StorageAPI.#CSRF);
        fd.append("files", JSON.stringify(allFiles));
        fd.append("attempts", attempts);

        $.ajax({
          url: "/storage/validate-uploads",
          type: "POST",
          data: fd,
          processData: false,
          contentType: false,
          success: response => {
            if (response.success) resolve(response);
            else {
              if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(response.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            if (status === "abort") {
              reject(new DOMException("Aborted", "AbortError"));
            } else {
              reject(new Error(xhr.responseText || error));
            }
          }
        });
      });

      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          return await sendValidation();
        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

    } catch (err) {
      console.error(err.message || err);
      showError(err.message || err);
      return false;
    }
  }

  static async UploadUnitaryFiles(upload_spec, files, progress_callback = null) {
    try {
      if (!files || !upload_spec) throw new Error("Invalid files or upload specification");

      const allFilePromises = [];
      const allFilesProgress = [];
      const allFiles = [];

      for (let fileIndex = 0; fileIndex < files.length; fileIndex++) {

        const file = files[fileIndex];
        const spec = upload_spec.data[fileIndex];
        const version_id = spec.version_id;

        const { restored, incomplete, falsely_incomplete, new_version, new_file } = spec;

        if (restored || falsely_incomplete) continue;

        const chunks = [];
        let part = 0;

        if (incomplete) {
          const missing = spec.missing_parts || [];
          for (const range of missing) {
            if (Array.isArray(range)) {
              chunks.push({
                part,
                blob: file.slice(range[0] * StorageAPI.#CHUNK_SIZE,
                  (range[1] + 1) * StorageAPI.#CHUNK_SIZE)
              });
            } else {
              chunks.push({
                part,
                blob: file.slice(range * StorageAPI.#CHUNK_SIZE,
                  (range + 1) * StorageAPI.#CHUNK_SIZE)
              });
            }
            part++;
          }
        } else if (new_version || new_file) {
          chunks.push({ part: 0, blob: file });
        }

        allFilesProgress.push({ version_id, progress: 0 });
        allFiles.push({ version_id, file });

        StorageAPI.#activeOperations[version_id] = {
          version_id,
          controller: new AbortController(),
          upload: true
        };

        const controller = StorageAPI.#activeOperations[version_id].controller;

        const callerId = StorageAPI.#asyncPool.registerCaller();

        const uploadPromise = StorageAPI.#asyncPool.runArray(
          callerId,
          chunks,
          async ({ blob, part }) => {

            if (controller?.signal.aborted)
              throw new DOMException("Aborted", "AbortError");

            let attempts = 0;

            const sendChunk = () => new Promise((resolve, reject) => {

              const fd = new FormData();
              fd.append("_csrf", StorageAPI.#CSRF);
              fd.append("file", blob);
              fd.append("version_id", version_id);
              fd.append("attempts", attempts);

              const xhr = $.ajax({
                url: "/storage/upload-file",
                type: "POST",
                data: fd,
                processData: false,
                contentType: false,

                xhr: () => {
                  const x = $.ajaxSettings.xhr();

                  if (progress_callback && x.upload) {
                    x.upload.addEventListener("progress", e => {
                      if (!e.lengthComputable) return;

                      const fileObj = allFiles.find(f => f.version_id === version_id);
                      const totalSize = fileObj.file.size;

                      const bytesBefore = part * StorageAPI.#CHUNK_SIZE;
                      const bytesNow = e.loaded;
                      const totalLoaded = Math.min(bytesBefore + bytesNow, totalSize);

                      const percent = Math.round((totalLoaded / totalSize) * 100);

                      const idx = allFilesProgress.findIndex(p => p.version_id === version_id);
                      if (idx !== -1) {
                        allFilesProgress[idx].progress = percent;
                        progress_callback([...allFilesProgress]);
                      }
                    });
                  }
                  return x;
                },

                success: resp => {
                  if (resp.success) resolve(resp);
                  else {
                    if (resp.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
                    reject(new Error(resp.message || "Unknown error"));
                  }
                },

                error: (xhr, status, error) => {
                  if (status === "abort") {
                    reject(new DOMException("Aborted", "AbortError"));
                  } else {
                    reject(new Error(xhr.responseText || error));
                  }
                }
              });

              if (controller)
                controller.signal.addEventListener("abort", () => xhr.abort(), { once: true });
            });

            while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
              try {
                await sendChunk();
                break;
              } catch (err) {
                if (err.name === "AbortError") {
                  StorageAPI.#asyncPool.cancelCallerTasks(callerId);

                  const idx = allFilesProgress.findIndex(p => p.version_id === version_id);
                  if (idx !== -1) allFilesProgress.splice(idx, 1);
                  if (progress_callback) progress_callback([...allFilesProgress]);

                  const idx2 = allFiles.findIndex(f => f.version_id === version_id);
                  if (idx2 !== -1) allFiles.splice(idx2, 1);

                  return;
                }
                attempts++;
                if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
                await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
              }
            }
          }
        );

        allFilePromises.push(uploadPromise);
      }

      if (progress_callback) progress_callback([...allFilesProgress]);

      await Promise.allSettled(allFilePromises);

      const ops = Object.values(StorageAPI.#activeOperations);
      const isRevertAll = ops.reduce((result, op) => {
        if (!op.upload) return result; // ignore non-upload ops
        return result && !op.controller.signal.aborted;
      }, false);

      if (isRevertAll) allFiles.splice(0, allFiles.length);

      if (allFiles.length === 0) return false;

      let attempts = 0;

      const sendValidation = () => new Promise((resolve, reject) => {
        const fd = new FormData();
        fd.append("_csrf", StorageAPI.#CSRF);
        fd.append("files", JSON.stringify(allFiles.map(f => ({ version_id: f.version_id }))));
        fd.append("attempts", attempts);

        $.ajax({
          url: "/storage/validate-uploads",
          type: "POST",
          data: fd,
          processData: false,
          contentType: false,
          success: resp => {
            if (resp.success) resolve(resp);
            else {
              if (resp.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(resp.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            if (status === "abort")
              reject(new DOMException("Aborted", "AbortError"));
            else
              reject(new Error(xhr.responseText || error));
          }
        });
      });

      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try { return await sendValidation(); }
        catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

    } catch (err) {
      showError(err.message || err);
      return false;
    }
  }

  static StopFileUpload(version_id) {
    try {
      if (!version_id) throw new Error('ID della versione del file è invalido');
      const controller = StorageAPI.#activeOperations[version_id]?.controller;
      if (controller) controller.abort();

      return true;
    } catch (err) {
      showError(err.message || 'Sospensione del caricamento file è fallita');
      console.info(err.message || err);
      return false;
    }
  }

  static StopAllFileUploads() {
    try {
      Object.values(StorageAPI.#activeOperations).forEach(op => {
        if (op.upload) op.controller?.abort();
      });

      return true;
    } catch (err) {
      showError(err.message || 'Sospensione del caricamento file è fallita');
      console.info(err.message || err);
      return false;
    }
  }

  static async RevertFileUpload(version_id) {
    StorageAPI.StopFileUpload(version_id);
    delete StorageAPI.#activeOperations[version_id];

    let attempts = 0;

    const buildFormData = () => {
      const fd = new FormData();
      fd.append('_csrf', StorageAPI.#CSRF);
      fd.append('version_ids', JSON.stringify([version_id]));
      fd.append('attempts', attempts);
      return fd;
    };

    const sendRequest = () => new Promise((resolve, reject) => {
      $.ajax({
        url: "/storage/revert-file-uploads",
        type: "POST",
        data: buildFormData(),
        processData: false,
        contentType: false,
        success: resolve,
        error: (xhr, status, err) => reject(new Error(xhr.responseText || err)),
      });
    });

    try {
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          const response = await sendRequest();

          if (response.success === true) return true;
          if (response.type === "logic") break;

          throw new Error(response.message || "Unknown error");

        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(res => setTimeout(res, StorageAPI.#RETRY_DELAY));
        }
      }

      throw new Error("Max attempts reached");

    } catch (err) {
      showError(err.message || "Sospensione del caricamento file è fallita");
      console.info(err.message || err);
      return false;
    }
  }

  static async RevertAllFilesUpload() {
    StorageAPI.StopAllFileUploads();

    let version_ids = [];
    Object.values(StorageAPI.#activeOperations).forEach(op => {
      if (op?.upload) version_ids.push(op.version_id);
    });
    StorageAPI.#activeOperations = new Map();

    if (version_ids.length === 0) return false;

    let attempts = 0;

    const buildFormData = () => {
      const fd = new FormData();
      fd.append('_csrf', StorageAPI.#CSRF);
      fd.append('version_ids', JSON.stringify(version_ids));
      fd.append('attempts', attempts);
      return fd;
    };

    const sendRequest = () => new Promise((resolve, reject) => {
      $.ajax({
        url: "/storage/revert-file-uploads",
        type: "POST",
        data: buildFormData(),
        processData: false,
        contentType: false,
        success: resolve,
        error: (xhr, status, err) => reject(new Error(xhr.responseText || err)),
      });
    });

    try {
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          const response = await sendRequest();

          if (response.success) return true;
          if (response.type === "logic") break;

          throw new Error(response.message || "Unknown error");

        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

      throw new Error("Max attempts reached");

    } catch (err) {
      showError(err.message || 'Sospensione del caricamento file è fallita');
      console.info(err.message || err);
      return false;
    }
  }

  static async RenameFile(file_id, new_name) {
    try {
      if (!file_id) throw new Error('ID del file invalido');
      if (!new_name) throw new Error('Nuovo nome invalido');

      let attempts = 0;

      const buildFormData = () => {
        const fd = new FormData();
        fd.append('_csrf', StorageAPI.#CSRF);
        fd.append('file_id', file_id);
        fd.append('name', new_name);
        fd.append('attempts', attempts);
        return fd;
      };

      const sendRequest = () => new Promise((resolve, reject) => {
        $.ajax({
          url: "/storage/rename-file",
          type: 'POST',
          data: buildFormData(),
          processData: false,
          contentType: false,
          success: response => {
            if (response.success) {
              console.info(response.message);
              resolve(response);
            } else {
              if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(response.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            reject(new Error(xhr.responseText || error));
          }
        });
      });

      // Retry loop
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          await sendRequest();
          break;
        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

      return true;
    } catch (err) {
      showError(err.message || 'Rinomina del file è fallita');
      console.info(err.message || err);
    }
  }

  static async MoveFiles(file_ids, folder_id) {
    try {
      if (!file_ids) throw new Error('ID del file invalido');
      if (!folder_id) throw new Error('ID della cartella invalido');

      let attempts = 0;

      const buildFormData = () => {
        const fd = new FormData();
        fd.append('_csrf', StorageAPI.#CSRF);
        fd.append('file_ids', JSON.stringify(file_ids));
        fd.append('folder_id', folder_id);
        fd.append('attempts', attempts);
        return fd;
      };

      const sendRequest = () => new Promise((resolve, reject) => {
        $.ajax({
          url: "/storage/move-files",
          type: 'POST',
          data: buildFormData(),
          processData: false,
          contentType: false,
          success: response => {
            if (response.success) {
              console.info(response.message);
              resolve(response);
            } else {
              if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(response.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            reject(new Error(xhr.responseText || error));
          }
        });
      });

      // Retry loop
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          await sendRequest();
          break;
        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

      return true;
    } catch (err) {
      showError(err.message || 'Spostamento del file è fallito');
      console.info(err.message || err);
      return false;
    }
  }

  static async CopyFiles(file_ids, folder_id) {
    try {
      if (!file_ids) throw new Error('ID del file invalido');
      if (!folder_id) throw new Error('ID della cartella invalido');

      let attempts = 0;

      const buildFormData = () => {
        const fd = new FormData();
        fd.append('_csrf', StorageAPI.#CSRF);
        fd.append('file_ids', JSON.stringify(file_ids));
        fd.append('folder_id', folder_id);
        fd.append('attempts', attempts);
        return fd;
      };

      const sendRequest = () => new Promise((resolve, reject) => {
        $.ajax({
          url: "/storage/copy-files",
          type: 'POST',
          data: buildFormData(),
          processData: false,
          contentType: false,
          success: response => {
            if (response.success) {
              console.info(response.message);
              resolve(response);
            } else {
              if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(response.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            reject(new Error(xhr.responseText || error));
          }
        });
      });

      // Retry loop
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          await sendRequest();
          break;
        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

      return true;
    } catch (err) {
      showError(err.message || 'Copia del file è fallita');
      console.info(err.message || err);
      return false;
    }
  }

  static async DeleteFiles(file_ids) {
    try {
      if (!file_ids) throw new Error('ID dei file invalidi');

      const nonDownloadingFileIds = file_ids.filter(fileId => {
        if (StorageAPI.#activeOperations[fileId]?.download) {
          const { download, controller } = StorageAPI.#activeOperations[fileId];
          return !(download && controller && !controller.signal.aborted);
        } else {
          return true;
        }
      });

      if (nonDownloadingFileIds.length === 0) return;

      let attempts = 0;

      const buildFormData = () => {
        const fd = new FormData();
        fd.append('_csrf', StorageAPI.#CSRF);
        fd.append('file_ids', JSON.stringify(nonDownloadingFileIds));
        fd.append('attempts', attempts);
        return fd;
      };

      const sendRequest = () => new Promise((resolve, reject) => {
        $.ajax({
          url: "/storage/delete-files",
          type: 'POST',
          data: buildFormData(),
          dataType: 'json',
          processData: false,
          contentType: false,
          success: response => {
            if (response.success) {
              console.info(response.message);
              resolve(response);
            } else {
              if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(response.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            reject(new Error(xhr.responseText || error));
          }
        });
      });

      // Retry loop
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          await sendRequest();
          break;
        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

      return true;
    } catch (err) {
      showError(err.message || 'Eliminazione dei file è fallita');
      console.info(err.message || err);
      return false;
    }
  }

  static async DeleteVersions(version_ids) {
    try {
      if (!version_ids) throw new Error('ID dei file invalidi');

      let attempts = 0;

      const buildFormData = () => {
        const fd = new FormData();
        fd.append('_csrf', StorageAPI.#CSRF);
        fd.append('version_ids', JSON.stringify(version_ids));
        fd.append('attempts', attempts);
        return fd;
      };

      const sendRequest = () => new Promise((resolve, reject) => {
        $.ajax({
          url: "/storage/delete-versions",
          type: 'POST',
          data: buildFormData(),
          dataType: 'json',
          processData: false,
          contentType: false,
          success: response => {
            if (response.success) {
              console.info(response.message);
              resolve(response);
            } else {
              if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
              reject(new Error(response.message || "Unknown error"));
            }
          },
          error: (xhr, status, error) => {
            reject(new Error(xhr.responseText || error));
          }
        });
      });

      // Retry loop
      while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
        try {
          await sendRequest();
          break;
        } catch (err) {
          attempts++;
          if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
          await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
        }
      }

      return true;
    } catch (err) {
      showError(err.message || 'Eliminazione delle versioni è fallita');
      console.info(err.message || err);
      return false;
    }
  }

  static async DownloadFile(file_id, version_id = null, progress_callback = null, success_callback = null) {
    const operationId = file_id;
    StorageAPI.#activeOperations[operationId] = { controller: new AbortController(), download: true }

    const controller = StorageAPI.#activeOperations[operationId].controller;

    const downloadPromise = (async () => {
      try {
        if (!file_id) {
          showError('ID del file invalido');
          return;
        }

        if (progress_callback) progress_callback(false, "0%");
        let attempts = 0;

        const buildFormData = () => {
          const fd = new FormData();
          fd.append('_csrf', StorageAPI.#CSRF);
          fd.append('file_id', file_id);
          fd.append('attempts', attempts);
          if (version_id) fd.append("version_id", version_id);
          return fd;
        };

        let info = null;
        const sendRequest = () => new Promise((resolve, reject) => {
          const xhr = $.ajax({
            url: "/storage/get-file-info",
            type: 'POST',
            data: buildFormData(),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: response => {
              if (response.success) {
                console.info(response.message);
                resolve(response);
              } else {
                if (response.type === "logic") attempts = StorageAPI.#RETRY_ATTEMPTS;
                reject(new Error(response.message || "Unknown error"));
              }
            },
            error: (xhr, status, error) => {
              if (status === "abort") {
                reject(new DOMException("Aborted", "AbortError"));
              } else {
                reject(new Error(xhr.responseText || error));
              }
            }
          });

          if (controller) {
            controller.signal.addEventListener("abort", () => {
              xhr.abort();
              reject(new DOMException("Aborted", "AbortError"));
            });
          }
        });

        // Retry loop
        while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
          try {
            info = await sendRequest();
            break;
          } catch (err) {
            if (err.name == "AbortError") throw err;
            attempts++;
            if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
            await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
          }
        }

        if (!info.success) throw new Error(info.message);

        const totalChunks = info.file.parts;

        if (!info.file.complete) throw new Error('File incompleto');

        if (!window.showSaveFilePicker)
          throw new Error("Browser non supporta File System Access API");

        const handle = await window.showSaveFilePicker({ suggestedName: info.file.name });
        const writable = await handle.createWritable();

        let completedChunks = 0;

        const callerId = StorageAPI.#asyncPool.registerCaller();

        const chunks = await StorageAPI.#asyncPool.runArray(callerId, [...Array(totalChunks).keys()], async (i) => {
          if (controller?.signal.aborted) {
            throw new DOMException("Aborted", "AbortError");
          }

          let attempts = 0;

          let chunk = null;
          const fetchChunk = () => {
            const fd = new FormData();
            fd.append('_csrf', StorageAPI.#CSRF);
            fd.append('file_id', file_id);
            fd.append('part', i);
            fd.append('attempts', attempts);
            if (version_id) fd.append("version_id", version_id);

            return fetch("/storage/download-chunk", {
              method: "POST",
              body: fd,
              signal: controller.signal
            });
          };

          // Retry loop
          while (attempts <= StorageAPI.#RETRY_ATTEMPTS) {
            try {
              chunk = await fetchChunk();

              const reader = chunk.body.getReader();

              let offset = i * StorageAPI.#CHUNK_SIZE;

              while (true) {
                const { value, done } = await reader.read();
                if (done) break;
                await writable.write({
                  type: "write",
                  position: offset,
                  data: value
                });
                offset += value.length;

                if (controller.signal.aborted) {
                  await reader.cancel();
                  throw new DOMException("Aborted", "AbortError");
                }
              }

              break;
            } catch (err) {
              if (err.name == "AbortError") {
                StorageAPI.#asyncPool.cancelCallerTasks(callerId);
                throw err;
              }
              attempts++;
              if (attempts > StorageAPI.#RETRY_ATTEMPTS) throw err;
              await new Promise(r => setTimeout(r, StorageAPI.#RETRY_DELAY));
            }
          }

          completedChunks++;
          if (progress_callback) {
            const percent = (completedChunks / totalChunks) * 100;
            progress_callback(true, percent.toFixed(0));
          }

          return chunk;
        });

        await writable.close();

        return true;
      } catch (err) {
        if (err.name === "AbortError") {
          console.info("Upload annullato dall'utente");
          return { aborted: true };
        }

        showError(err.message || 'Download del file è fallito');
        console.info(err.message);
        if (progress_callback) progress_callback(false, `0%`);
      } finally {
        StorageAPI.#activeOperations[operationId].controller = null;
      }
    })();

    return downloadPromise;
  }

  static async StopFileDownload(file_id) {
    try {
      if (!file_id) throw new Error('ID del file invalido');

      const operationId = file_id;
      const controller = StorageAPI.#activeOperations[operationId].controller;

      if (controller) controller.abort();

      return true;
    } catch (err) {
      showError(err.message || 'Cancellazione del donwload del file è fallita');
      console.info(err.message || err);
    }
  }

  static StopAllFilesDownloads() {
    try {
      Object.values(StorageAPI.#activeOperations).forEach(op => {
        if (op.download) op.controller?.abort();
      });

      return true;
    } catch (err) {
      showError(err.message || 'Sospensione del download dei file è fallita');
      console.info(err.message || err);
      return false;
    }
  }
}