import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/dashboard')
WebUI.verifyElementVisible(findTestObject('Object Repository/Common_Navigasi/pesan_403_Akses_Ditolak'))
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/owner/dashboard')
WebUI.verifyElementVisible(findTestObject('Object Repository/Common_Navigasi/pesan_403_Akses_Ditolak'))
WebUI.closeBrowser()
