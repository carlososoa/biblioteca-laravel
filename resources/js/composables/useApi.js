import axios from 'axios'

export function useApi() {
    async function searchBooks(query) {
        const { data } = await axios.get('/books/search', {
            params: { q: query }
        })
        return data.data
    }

    async function getAvailableCopies(bookId) {
        const { data } = await axios.get(`/books/${bookId}/copies/available`)
        return data.data
    }

    async function searchMember(document) {
        const { data } = await axios.get('/members/search', {
            params: { document }
        })
        return data.data
    }

    async function getActiveLoans() {
        const { data } = await axios.get('/loans/active')
        return data.data
    }

    async function returnLoan(loanId) {
        const { data } = await axios.post(`/loans/${loanId}/return`)
        return data.data
    }

    async function searchAvailability(query) {
    const { data } = await axios.get('/availability/search', {
        params: { q: query }
    })
    return data.data
    }
    async function getBook(bookId) {
    const { data } = await axios.get(`/books/${bookId}/detail`)
    return data
    }

    return {
        searchBooks,
        getAvailableCopies,
        searchMember,
        getActiveLoans,
        returnLoan,
        searchAvailability,
        getBook,
        
    }
}