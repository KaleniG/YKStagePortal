class CodiceFiscaleValidator {
  static #oddMap = {
    '0':1,'1':0,'2':5,'3':7,'4':9,'5':13,'6':15,'7':17,'8':19,'9':21,
    'A':1,'B':0,'C':5,'D':7,'E':9,'F':13,'G':15,'H':17,'I':19,'J':21,
    'K':2,'L':4,'M':18,'N':20,'O':11,'P':3,'Q':6,'R':8,'S':12,'T':14,
    'U':16,'V':10,'W':22,'X':25,'Y':24,'Z':23
  };

  static #evenMap = {
    '0':0,'1':1,'2':2,'3':3,'4':4,'5':5,'6':6,'7':7,'8':8,'9':9,
    'A':0,'B':1,'C':2,'D':3,'E':4,'F':5,'G':6,'H':7,'I':8,'J':9,
    'K':10,'L':11,'M':12,'N':13,'O':14,'P':15,'Q':16,'R':17,'S':18,
    'T':19,'U':20,'V':21,'W':22,'X':23,'Y':24,'Z':25
  };

  static #checkChars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

  static #pattern = /^[A-Z]{6}[0-9LMNPQRSTUV]{2}[A-EHLMPRST][0-9LMNPQRSTUV]{2}[A-Z][0-9LMNPQRSTUV]{3}[A-Z]$/;

  static #vowels = 'AEIOU';
  static #consonants = 'QWRTYPSDFGHJKLZXCVBNM';

  /**
   * Verifica se un codice fiscale è formalmente corretto e valido
   * @param {string} cf - Codice Fiscale da validare
   * @param {string} name - nome 
   * @param {string} surname - cognome
   * @returns {boolean} true se valido, false se non valido
   */
  static isValid(cf, name = '', surname = '') {
    if (!cf) return false;

    cf = cf.trim().toUpperCase();
    name = name.trim().toUpperCase();
    surname = surname.trim().toUpperCase();


    // 1️⃣ Lunghezza
    if (cf.length !== 16) return false;

    if(name && surname) {
      //controllo su nome e cognome
      var nameCodeGen = this.genNamesCode(name, true);
      var surnameCodeGen = this.genNamesCode(surname, false);

      var nameCode = this.getNameCode(cf);
      var surnameCode = this.getSurnameCode(cf);

      if(nameCodeGen != nameCode || surnameCodeGen != surnameCode) return false;
    }
    
    

    // 2️⃣ Pattern formale
    if (!this.#pattern.test(cf)) return false;

    // 3️⃣ Calcolo del carattere di controllo
    let sum = 0;
    for (let i = 0; i < 15; i++) {
      const c = cf[i];
      if (i % 2 === 0) sum += this.#oddMap[c];
      else sum += this.#evenMap[c];
    }

    const expectedCheck = this.#checkChars[sum % 26];
    const actualCheck = cf[15];
    return expectedCheck === actualCheck;
  }

  static genNamesCode(name, isName) {
    var code = '';
    name = name.toUpperCase().split('');

    var cons = this.getConsonants(name);

    var vow = this.getVowels(name);
    for(let i = 0; i < cons.length; i++ ) { //prende le prime tre consonanti
      if(code.length >= 3) break;
      if(isName && cons.length > 3 && i == 1) continue; //se il nome ha quattro consonanti o più vengono prese la prima la terza e la quarta
      code += cons[i];
    }
    if(vow.length >= 3 - code.length - 1) {
      for(let i = 0; i < 3 - (code.length - 1); i++) { //se non ci sono abbastanza consonanti prende le vocali rimanenti
        if(code.length >= 3) break;
        code += vow[i];
      }
    }
    for(let i = 0; i < 3 - (code.length - 1); i++) { //se ancora non ci sono abbastanza caratteri aggiunge delle X alla fine
      if(code.length >= 3) break;
      code += 'X';
    }

    return code;
  }

  static getConsonants(name) {
    return name.filter((char) => {
      return this.#consonants.includes(char);
    });
  }

  static getVowels(name) {
    return name.filter((char) => {
      return this.#vowels.includes(char);
    });
  }

  static getCityCode(cf) {
    if (!this.isValid(cf)) return null;
    return cf.substring(11, 15);
    //MRNFRC06T13H501P
  }

  static getSurnameCode(cf) {
    return cf.substring(0, 3);
  }

  static getNameCode(cf) {
    return cf.substring(3,6);
  }

  static getBirthDate(cf) {
    if (!this.isValid(cf)) return null;
    const year = parseInt(cf.substring(6, 8), 10);
    let month = cf.substring(8, 9);
    switch (cf[8]) {
      case 'A': month = 1; break;
      case 'B': month = 2; break;
      case 'C': month = 3; break;
      case 'D': month = 4; break;
      case 'E': month = 5; break;
      case 'H': month = 6; break;
      case 'L': month = 7; break;
      case 'M': month = 8; break;
      case 'P': month = 9; break;
      case 'R': month = 10; break;
      case 'S': month = 11; break;
      case 'T': month = 12; break;
      default: return null;
    }
    let day = parseInt(cf.substring(9, 11), 10);
    const currentYear = new Date().getFullYear() % 100;
    const fullYear = year <= currentYear ? 2000 + year : 1900 + year;
    if (day > 40) day -= 40;
    return new Date(fullYear, month - 1, day);
  }
}
